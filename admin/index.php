<?php
$activeNav = 'index';
$pageTitle = 'Dashboard';
require __DIR__ . '/../includes/admin_header.php';

$counts = [
    'students'    => (int) db()->query('SELECT COUNT(*) FROM users WHERE role = "student"')->fetchColumn(),
    'exams'       => (int) db()->query('SELECT COUNT(*) FROM exams')->fetchColumn(),
    'published'   => (int) db()->query('SELECT COUNT(*) FROM exams WHERE is_published = 1')->fetchColumn(),
    'attempts'    => (int) db()->query('SELECT COUNT(*) FROM attempts WHERE status <> "in_progress"')->fetchColumn(),
    'pending_pay' => (int) db()->query('SELECT COUNT(*) FROM payments WHERE status = "pending"')->fetchColumn(),
    'pending_enr' => (int) db()->query('SELECT COUNT(*) FROM enrollments WHERE status = "pending"')->fetchColumn(),
];

$recent = db()->query(
    'SELECT a.*, u.full_name, ex.title FROM attempts a
     JOIN users u ON u.id = a.user_id JOIN exams ex ON ex.id = a.exam_id
     WHERE a.status <> "in_progress" ORDER BY a.submitted_at DESC LIMIT 8'
)->fetchAll();
?>
<div class="stat-grid">
    <div class="stat"><span class="stat-num"><?= $counts['students'] ?></span><span class="stat-label">Students</span></div>
    <div class="stat"><span class="stat-num"><?= $counts['exams'] ?></span><span class="stat-label">Exams</span></div>
    <div class="stat"><span class="stat-num"><?= $counts['published'] ?></span><span class="stat-label">Published</span></div>
    <div class="stat"><span class="stat-num"><?= $counts['attempts'] ?></span><span class="stat-label">Attempts</span></div>
    <a class="stat stat-link" href="<?= e(url('admin/payments.php')) ?>"><span class="stat-num"><?= $counts['pending_pay'] ?></span><span class="stat-label">Pending payments</span></a>
    <a class="stat stat-link" href="<?= e(url('admin/enrollments.php')) ?>"><span class="stat-num"><?= $counts['pending_enr'] ?></span><span class="stat-label">Pending enrollments</span></a>
</div>

<div class="card">
    <div class="card-head"><h2>Recent results</h2></div>
    <?php if (!$recent): ?>
        <p class="muted">No exam attempts yet.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Student</th><th>Exam</th><th>Score</th><th>Result</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $r): ?>
                <tr>
                    <td><?= e($r['full_name']) ?></td>
                    <td><?= e($r['title']) ?></td>
                    <td><?= (int)$r['score'] ?>/<?= (int)$r['total_marks'] ?> (<?= number_format((float)$r['percent'], 1) ?>%)</td>
                    <td><span class="badge <?= $r['passed'] ? 'badge-approved' : 'badge-rejected' ?>"><?= $r['passed'] ? 'Pass' : 'Fail' ?></span></td>
                    <td><?= e($r['submitted_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="quick-actions">
    <a class="btn btn-primary" href="<?= e(url('admin/exam_edit.php')) ?>">+ New exam</a>
    <a class="btn btn-ghost" href="<?= e(url('admin/notes.php')) ?>">Upload notes</a>
    <a class="btn btn-ghost" href="<?= e(url('admin/students.php')) ?>">Manage students</a>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
