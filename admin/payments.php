<?php
$activeNav = 'payments';
$pageTitle = 'Payments';
require __DIR__ . '/../includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['approved', 'rejected'], true)) {
        $sel = db()->prepare('SELECT * FROM payments WHERE id = ?');
        $sel->execute([$id]);
        $pay = $sel->fetch();
        if ($pay) {
            db()->prepare('UPDATE payments SET status = ?, reviewed_by = ? WHERE id = ?')
                ->execute([$status, current_user()['id'], $id]);
            // Sync the enrollment when a payment is approved/rejected.
            $enrStatus = $status === 'approved' ? 'approved' : 'rejected';
            db()->prepare(
                'INSERT INTO enrollments (user_id, exam_id, status) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE status = VALUES(status)'
            )->execute([$pay['user_id'], $pay['exam_id'], $enrStatus]);
            flash('Payment ' . $status . ' and enrollment updated.');
        }
    }
    redirect('admin/payments.php');
}

$rows = db()->query(
    'SELECT p.*, u.full_name, u.phone, ex.title FROM payments p
     JOIN users u ON u.id = p.user_id JOIN exams ex ON ex.id = p.exam_id
     ORDER BY FIELD(p.status, "pending", "approved", "rejected"), p.created_at DESC'
)->fetchAll();
?>
<div class="card-head"><h2>Payments</h2></div>
<div class="card">
    <?php if (!$rows): ?>
        <p class="muted">No payments submitted yet.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Student</th><th>Exam</th><th>Amount</th><th>Method</th><th>Reference</th><th>Proof</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['full_name']) ?><br><span class="muted"><?= e($r['phone']) ?></span></td>
                    <td><?= e($r['title']) ?></td>
                    <td><?= e(money((float)$r['amount'])) ?></td>
                    <td><?= e($r['method']) ?></td>
                    <td><?= e($r['reference']) ?: '<span class="muted">—</span>' ?></td>
                    <td><?php if ($r['proof_path']): ?><a href="<?= e(url($r['proof_path'])) ?>" target="_blank" rel="noopener">View</a><?php else: ?><span class="muted">—</span><?php endif; ?></td>
                    <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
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
