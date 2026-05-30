<?php
require_once __DIR__ . '/includes/functions.php';
start_secure_session();
require_login();
if (is_admin()) {
    redirect('admin/index.php');
}
$pageTitle = 'Dashboard';
$u = current_user();

$enrollments = db()->prepare(
    'SELECT e.*, ex.title, ex.duration_minutes, ex.pass_percent, ex.price,
            (SELECT COUNT(*) FROM questions q WHERE q.exam_id = ex.id) AS question_count
     FROM enrollments e JOIN exams ex ON ex.id = e.exam_id
     WHERE e.user_id = ? ORDER BY e.created_at DESC'
);
$enrollments->execute([$u['id']]);
$enrollments = $enrollments->fetchAll();

$attempts = db()->prepare(
    'SELECT a.*, ex.title FROM attempts a JOIN exams ex ON ex.id = a.exam_id
     WHERE a.user_id = ? AND a.status <> "in_progress" ORDER BY a.submitted_at DESC LIMIT 10'
);
$attempts->execute([$u['id']]);
$attempts = $attempts->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<h1 class="page-title">My dashboard</h1>
<p class="muted">Welcome, <?= e($u['full_name']) ?> &middot; <?= e($u['grade']) ?></p>

<section class="section">
    <div class="section-head">
        <h2>My exams</h2>
        <a class="btn btn-ghost" href="<?= e(url('index.php#exams')) ?>">Browse all exams</a>
    </div>
    <?php if (!$enrollments): ?>
        <p class="muted">You haven't enrolled in any exam yet. <a href="<?= e(url('index.php#exams')) ?>">Browse exams</a>.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Exam</th><th>Status</th><th>Duration</th><th>Questions</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($enrollments as $en): ?>
                    <tr>
                        <td><?= e($en['title']) ?></td>
                        <td><span class="badge badge-<?= e($en['status']) ?>"><?= e(ucfirst($en['status'])) ?></span></td>
                        <td><?= (int)$en['duration_minutes'] ?> min</td>
                        <td><?= (int)$en['question_count'] ?></td>
                        <td><a class="btn btn-sm btn-primary" href="<?= e(url('exam.php?id=' . (int)$en['exam_id'])) ?>">Open</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="section">
    <h2>Recent results</h2>
    <?php if (!$attempts): ?>
        <p class="muted">No completed exams yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Exam</th><th>Score</th><th>Result</th><th>Date</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($attempts as $at): ?>
                    <tr>
                        <td><?= e($at['title']) ?></td>
                        <td><?= (int)$at['score'] ?>/<?= (int)$at['total_marks'] ?> (<?= number_format((float)$at['percent'], 1) ?>%)</td>
                        <td><span class="badge <?= $at['passed'] ? 'badge-approved' : 'badge-rejected' ?>"><?= $at['passed'] ? 'Passed' : 'Failed' ?></span></td>
                        <td><?= e($at['submitted_at']) ?></td>
                        <td><a class="btn btn-sm btn-ghost" href="<?= e(url('result_view.php?attempt=' . (int)$at['id'])) ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
