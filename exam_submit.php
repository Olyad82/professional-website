<?php
require_once __DIR__ . '/includes/functions.php';
start_secure_session();
require_login();
$u = current_user();

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost) {
    verify_csrf();
    $attemptId = (int) ($_POST['attempt_id'] ?? 0);
    $answers   = $_POST['answer'] ?? [];
} else {
    $attemptId = (int) clean('attempt', 'get');
    $answers   = [];
}

$stmt = db()->prepare('SELECT * FROM attempts WHERE id = ? AND user_id = ?');
$stmt->execute([$attemptId, $u['id']]);
$attempt = $stmt->fetch();
if (!$attempt) {
    redirect('dashboard.php');
}
if ($attempt['status'] !== 'in_progress') {
    redirect('result_view.php?attempt=' . $attemptId);
}

$auto = (clean('auto', 'get') === '1') || (strtotime($attempt['expires_at']) <= time());

// Load the exam's questions with correct answers.
$qStmt = db()->prepare('SELECT id, correct_option, marks FROM questions WHERE exam_id = ?');
$qStmt->execute([$attempt['exam_id']]);
$questions = $qStmt->fetchAll();

$score = 0;
$pdo = db();
$pdo->beginTransaction();
try {
    $ins = $pdo->prepare(
        'INSERT INTO answers (attempt_id, question_id, selected_option, is_correct)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE selected_option = VALUES(selected_option), is_correct = VALUES(is_correct)'
    );
    foreach ($questions as $q) {
        $qid = (int) $q['id'];
        $sel = $answers[$qid] ?? null;
        if (!in_array($sel, ['a', 'b', 'c', 'd'], true)) {
            $sel = null;
        }
        $correct = ($sel !== null && $sel === $q['correct_option']) ? 1 : 0;
        if ($correct) {
            $score += (int) $q['marks'];
        }
        $ins->execute([$attemptId, $qid, $sel, $correct]);
    }

    $totalMarks = (int) $attempt['total_marks'];
    $percent = $totalMarks > 0 ? round($score / $totalMarks * 100, 2) : 0;
    $passed = 0;
    $exStmt = $pdo->prepare('SELECT pass_percent FROM exams WHERE id = ?');
    $exStmt->execute([$attempt['exam_id']]);
    $passPercent = (int) $exStmt->fetchColumn();
    if ($percent >= $passPercent) {
        $passed = 1;
    }

    $upd = $pdo->prepare(
        'UPDATE attempts SET status = ?, score = ?, percent = ?, passed = ?, submitted_at = NOW()
         WHERE id = ?'
    );
    $upd->execute([$auto ? 'auto_submitted' : 'submitted', $score, $percent, $passed, $attemptId]);
    $pdo->commit();
} catch (Throwable $ex) {
    $pdo->rollBack();
    throw $ex;
}

unset($_SESSION['exam_layout'][$attemptId]);
log_security($auto ? 'exam_auto_submitted' : 'exam_submitted', 'Score: ' . $score . '/' . $attempt['total_marks'], $attemptId);

redirect('result_view.php?attempt=' . $attemptId);
