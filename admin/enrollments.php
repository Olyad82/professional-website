<?php
$activeNav = 'enrollments';
$pageTitle = 'Enrollments';
require __DIR__ . '/../includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['approved', 'rejected', 'pending'], true)) {
        db()->prepare('UPDATE enrollments SET status = ? WHERE id = ?')->execute([$status, $id]);
        flash('Enrollment ' . $status . '.');
    }
    redirect('admin/enrollments.php');
}

$rows = db()->query(
    'SELECT en.*, u.full_name, u.phone, ex.title FROM enrollments en
     JOIN users u ON u.id = en.user_id JOIN exams ex ON ex.id = en.exam_id
     ORDER BY FIELD(en.status, "pending", "approved", "rejected"), en.created_at DESC'
)->fetchAll();
?>
<div class="card-head"><h2>Enrollments</h2></div>
<div class="card">
    <?php if (!$rows): ?>
        <p class="muted">No enrollments yet.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Student</th><th>Phone</th><th>Exam</th><th>Status</th><th>Requested</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['full_name']) ?></td>
                    <td><?= e($r['phone']) ?></td>
                    <td><?= e($r['title']) ?></td>
                    <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                    <td><?= e($r['created_at']) ?></td>
                    <td class="actions">
                        <form method="post" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-primary" name="status" value="approved">Approve</button>
                            <button class="btn btn-sm btn-danger" name="status" value="rejected">Reject</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
