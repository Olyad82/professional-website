<?php
$activeNav = 'exams';
$pageTitle = 'Exams';
require __DIR__ . '/../includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'toggle') {
        $stmt = db()->prepare('UPDATE exams SET is_published = 1 - is_published WHERE id = ?');
        $stmt->execute([$id]);
        flash('Exam publish status updated.');
    } elseif ($action === 'delete') {
        $stmt = db()->prepare('DELETE FROM exams WHERE id = ?');
        $stmt->execute([$id]);
        flash('Exam deleted.');
    }
    redirect('admin/exams.php');
}

$exams = db()->query(
    'SELECT e.*, (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) AS qcount
     FROM exams e ORDER BY e.created_at DESC'
)->fetchAll();
?>
<div class="card-head">
    <h2>All exams</h2>
    <a class="btn btn-primary" href="<?= e(url('admin/exam_edit.php')) ?>">+ New exam</a>
</div>
<div class="card">
    <?php if (!$exams): ?>
        <p class="muted">No exams yet. Create your first exam.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Title</th><th>Questions</th><th>Duration</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($exams as $ex): ?>
                <tr>
                    <td><?= e($ex['title']) ?></td>
                    <td><?= (int)$ex['qcount'] ?></td>
                    <td><?= (int)$ex['duration_minutes'] ?> min</td>
                    <td><?= $ex['price'] > 0 ? e(money((float)$ex['price'])) : 'Free' ?></td>
                    <td><span class="badge <?= $ex['is_published'] ? 'badge-approved' : 'badge-pending' ?>"><?= $ex['is_published'] ? 'Published' : 'Draft' ?></span></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-ghost" href="<?= e(url('admin/exam_edit.php?id=' . (int)$ex['id'])) ?>">Edit</a>
                        <a class="btn btn-sm btn-ghost" href="<?= e(url('admin/questions.php?exam=' . (int)$ex['id'])) ?>">Questions</a>
                        <form method="post" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$ex['id'] ?>">
                            <button class="btn btn-sm btn-ghost" name="action" value="toggle"><?= $ex['is_published'] ? 'Unpublish' : 'Publish' ?></button>
                        </form>
                        <form method="post" class="inline" onsubmit="return confirm('Delete this exam and all its questions?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$ex['id'] ?>">
                            <button class="btn btn-sm btn-danger" name="action" value="delete">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
