<?php
require_once __DIR__ . '/includes/functions.php';
start_secure_session();
require_login();
if (is_admin()) {
    redirect('admin/index.php');
}

$examId = (int) clean('id', 'get');
$stmt = db()->prepare('SELECT * FROM exams WHERE id = ? AND is_published = 1');
$stmt->execute([$examId]);
$exam = $stmt->fetch();
if (!$exam) {
    redirect('dashboard.php');
}
$u = current_user();

// Access control.
if (enrollment_status((int)$u['id'], $examId) !== 'approved') {
    flash('You do not have access to this exam.', 'error');
    redirect('exam.php?id=' . $examId);
}

// Load questions.
$qStmt = db()->prepare('SELECT * FROM questions WHERE exam_id = ? ORDER BY sort_order, id');
$qStmt->execute([$examId]);
$questions = $qStmt->fetchAll();
if (!$questions) {
    flash('This exam has no questions yet.', 'error');
    redirect('exam.php?id=' . $examId);
}

// Find an in-progress attempt or create one.
$attStmt = db()->prepare('SELECT * FROM attempts WHERE user_id = ? AND exam_id = ? AND status = "in_progress" ORDER BY id DESC LIMIT 1');
$attStmt->execute([$u['id'], $examId]);
$attempt = $attStmt->fetch();

if ($attempt) {
    // Expired? Finalize it.
    if (strtotime($attempt['expires_at']) <= time()) {
        redirect('exam_submit.php?attempt=' . $attempt['id'] . '&auto=1');
    }
} else {
    // Enforce attempt limit.
    $used = db()->prepare('SELECT COUNT(*) FROM attempts WHERE user_id = ? AND exam_id = ? AND status <> "in_progress"');
    $used->execute([$u['id'], $examId]);
    if ((int)$used->fetchColumn() >= (int)$exam['max_attempts']) {
        flash('You have used all your attempts for this exam.', 'error');
        redirect('exam.php?id=' . $examId);
    }
    $totalMarks = array_sum(array_map(fn($q) => (int)$q['marks'], $questions));
    $expiresAt  = date('Y-m-d H:i:s', time() + (int)$exam['duration_minutes'] * 60);
    $ins = db()->prepare(
        'INSERT INTO attempts (user_id, exam_id, status, total_marks, total_questions, expires_at)
         VALUES (?, ?, "in_progress", ?, ?, ?)'
    );
    $ins->execute([$u['id'], $examId, $totalMarks, count($questions), $expiresAt]);
    $attemptId = (int) db()->lastInsertId();
    $attStmt->execute([$u['id'], $examId]);
    $attempt = $attStmt->fetch();
    log_security('exam_started', 'Exam #' . $examId . ' started', $attemptId);
}

$attemptId = (int) $attempt['id'];

// Build/restore a stable question + option order for this attempt.
if (empty($_SESSION['exam_layout'][$attemptId])) {
    $order = $questions;
    if ((int)$exam['shuffle_questions'] === 1) {
        shuffle($order);
    }
    $layout = [];
    foreach ($order as $q) {
        $opts = [];
        foreach (['a', 'b', 'c', 'd'] as $letter) {
            if ($q['option_' . $letter] !== null && $q['option_' . $letter] !== '') {
                $opts[] = $letter;
            }
        }
        if ((int)$exam['shuffle_options'] === 1) {
            shuffle($opts);
        }
        $layout[] = ['id' => (int)$q['id'], 'opts' => $opts];
    }
    $_SESSION['exam_layout'][$attemptId] = $layout;
}
$layout = $_SESSION['exam_layout'][$attemptId];

// Index questions by id for rendering.
$byId = [];
foreach ($questions as $q) {
    $byId[(int)$q['id']] = $q;
}

$remainingSeconds = max(0, strtotime($attempt['expires_at']) - time());

$pageTitle = 'Exam: ' . $exam['title'];
start_secure_session();
send_security_headers();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="exam-body" data-attempt="<?= $attemptId ?>"
      data-remaining="<?= (int)$remainingSeconds ?>"
      data-max-warnings="<?= (int)MAX_CHEAT_WARNINGS ?>"
      data-log-url="<?= e(url('log_event.php')) ?>">
<div id="cheat-overlay" class="cheat-overlay" hidden>
    <div class="cheat-box">
        <h2>⚠ Warning</h2>
        <p id="cheat-message">Leaving the exam window is not allowed.</p>
        <p class="muted">Warning <span id="cheat-count">0</span> of <?= (int)MAX_CHEAT_WARNINGS ?>. The exam will auto-submit if you continue.</p>
        <button type="button" id="cheat-resume" class="btn btn-primary">Return to exam</button>
    </div>
</div>

<header class="exam-topbar">
    <div class="exam-topbar-inner">
        <div>
            <strong><?= e($exam['title']) ?></strong>
            <span class="muted"><?= count($layout) ?> questions</span>
        </div>
        <div class="exam-timer" id="exam-timer" aria-live="polite">--:--</div>
    </div>
</header>

<main class="container exam-run">
    <form method="post" action="<?= e(url('exam_submit.php')) ?>" id="exam-form">
        <?= csrf_field() ?>
        <input type="hidden" name="attempt_id" value="<?= $attemptId ?>">
        <?php $n = 0; foreach ($layout as $item):
            $q = $byId[$item['id']] ?? null;
            if (!$q) { continue; }
            $n++; ?>
            <article class="question-card">
                <div class="question-no">Q<?= $n ?></div>
                <h3 class="question-text"><?= nl2br(e($q['question_text'])) ?></h3>
                <div class="options">
                    <?php foreach ($item['opts'] as $letter): ?>
                        <label class="option">
                            <input type="radio" name="answer[<?= (int)$q['id'] ?>]" value="<?= e($letter) ?>">
                            <span class="option-letter"><?= strtoupper($letter) ?></span>
                            <span class="option-text"><?= e($q['option_' . $letter]) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </article>
        <?php endforeach; ?>

        <div class="exam-submit-bar">
            <p class="muted">Make sure you have answered all questions before submitting.</p>
            <button type="submit" class="btn btn-primary btn-lg" id="submit-exam">Submit exam</button>
        </div>
    </form>
</main>

<script src="<?= e(url('assets/js/exam.js')) ?>"></script>
</body>
</html>
