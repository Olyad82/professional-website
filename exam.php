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
    http_response_code(404);
    $pageTitle = 'Not found';
    require __DIR__ . '/includes/header.php';
    echo '<h1 class="page-title">Exam not found</h1><p class="muted">This exam is unavailable.</p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$pageTitle = $exam['title'];
$u = current_user();

$qCount = db()->prepare('SELECT COUNT(*) FROM questions WHERE exam_id = ?');
$qCount->execute([$examId]);
$questionCount = (int) $qCount->fetchColumn();

$status = enrollment_status((int)$u['id'], $examId);
$isFree = ((float)$exam['price']) <= 0;

// Handle "enroll" action.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'enroll') {
    verify_csrf();
    if (!$status) {
        $newStatus = $isFree ? 'approved' : 'pending';
        $ins = db()->prepare('INSERT INTO enrollments (user_id, exam_id, status) VALUES (?, ?, ?)');
        $ins->execute([$u['id'], $examId, $newStatus]);
        if ($isFree) {
            flash('You are enrolled. You can start the exam now.');
        } else {
            flash('Enrollment requested. Please complete payment to get access.');
        }
    }
    redirect('exam.php?id=' . $examId);
}

// Notes attached to this exam.
$notes = db()->prepare('SELECT * FROM notes WHERE exam_id = ? OR exam_id IS NULL ORDER BY created_at DESC');
$notes->execute([$examId]);
$notes = $notes->fetchAll();

// Completed attempts for this exam.
$attemptStmt = db()->prepare('SELECT COUNT(*) FROM attempts WHERE user_id = ? AND exam_id = ? AND status <> "in_progress"');
$attemptStmt->execute([$u['id'], $examId]);
$usedAttempts = (int) $attemptStmt->fetchColumn();
$attemptsLeft = max(0, (int)$exam['max_attempts'] - $usedAttempts);

require __DIR__ . '/includes/header.php';
?>
<div class="exam-detail">
    <div class="exam-detail-main">
        <h1 class="page-title"><?= e($exam['title']) ?></h1>
        <div class="chip-row">
            <span class="chip"><?= (int)$exam['duration_minutes'] ?> minutes</span>
            <span class="chip"><?= $questionCount ?> questions</span>
            <span class="chip">Pass mark <?= (int)$exam['pass_percent'] ?>%</span>
            <span class="chip"><?= $isFree ? 'Free' : e(money((float)$exam['price'])) ?></span>
            <span class="chip"><?= (int)$exam['max_attempts'] ?> attempt(s)</span>
        </div>
        <p class="lead"><?= nl2br(e($exam['description'])) ?></p>

        <h2 class="section-title">Study notes</h2>
        <?php $accessible = ($status === 'approved'); ?>
        <?php if (!$notes): ?>
            <p class="muted">No notes uploaded for this exam yet.</p>
        <?php else: ?>
            <ul class="note-list">
                <?php foreach ($notes as $note): ?>
                    <li>
                        <div>
                            <strong><?= e($note['title']) ?></strong>
                            <?php if ($note['description']): ?><span class="muted"> — <?= e($note['description']) ?></span><?php endif; ?>
                        </div>
                        <?php if ($accessible): ?>
                            <a class="btn btn-sm btn-ghost" href="<?= e(url('download.php?note=' . (int)$note['id'])) ?>">Download</a>
                        <?php else: ?>
                            <span class="muted">Enroll to access</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <aside class="exam-detail-side">
        <div class="panel">
            <h3>Enrollment</h3>
            <?php if (!$status): ?>
                <p class="muted">You are not enrolled in this exam.</p>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="enroll">
                    <button class="btn btn-primary btn-block" type="submit">
                        <?= $isFree ? 'Enroll for free' : 'Enroll (' . e(money((float)$exam['price'])) . ')' ?>
                    </button>
                </form>
            <?php elseif ($status === 'pending'): ?>
                <p><span class="badge badge-pending">Pending</span></p>
                <p class="muted">Complete your payment so an admin can approve your access.</p>
                <a class="btn btn-primary btn-block" href="<?= e(url('payment.php?exam=' . $examId)) ?>">Submit / view payment</a>
            <?php elseif ($status === 'rejected'): ?>
                <p><span class="badge badge-rejected">Rejected</span></p>
                <p class="muted">Your enrollment was rejected. Please contact the administrator.</p>
            <?php else: /* approved */ ?>
                <p><span class="badge badge-approved">Approved</span></p>
                <?php if ($questionCount === 0): ?>
                    <p class="muted">This exam has no questions yet.</p>
                <?php elseif ($attemptsLeft <= 0): ?>
                    <p class="muted">You have used all your attempts for this exam.</p>
                <?php else: ?>
                    <p class="muted"><?= $attemptsLeft ?> attempt(s) remaining.</p>
                    <a class="btn btn-primary btn-block" href="<?= e(url('exam_run.php?id=' . $examId)) ?>">Start exam</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
