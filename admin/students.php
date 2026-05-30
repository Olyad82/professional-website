<?php
$activeNav = 'students';
$pageTitle = 'Students';
require __DIR__ . '/../includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'toggle_active') {
        db()->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ? AND role = "student"')->execute([$id]);
        flash('Student status updated.');
    } elseif ($action === 'enroll') {
        $examId = (int) ($_POST['exam_id'] ?? 0);
        if ($examId) {
            $stmt = db()->prepare(
                'INSERT INTO enrollments (user_id, exam_id, status) VALUES (?, ?, "approved")
                 ON DUPLICATE KEY UPDATE status = "approved"'
            );
            $stmt->execute([$id, $examId]);
            flash('Student enrolled and approved.');
        }
    }
    redirect('admin/students.php');
}

$students = db()->query(
    'SELECT u.*, (SELECT COUNT(*) FROM enrollments e WHERE e.user_id = u.id AND e.status = "approved") AS enrolled
     FROM users u WHERE u.role = "student" ORDER BY u.created_at DESC'
)->fetchAll();
$exams = db()->query('SELECT id, title FROM exams ORDER BY title')->fetchAll();
?>
<div class="card-head"><h2><?= count($students) ?> student(s)</h2></div>
<div class="card">
    <?php if (!$students): ?>
        <p class="muted">No students registered yet.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Name</th><th>Phone</th><th>Grade</th><th>Sex</th><th>Enrolled</th><th>Status</th><th>Quick enroll</th></tr></thead>
            <tbody>
            <?php foreach ($students as $s): ?>
                <tr>
                    <td><?= e($s['full_name']) ?></td>
                    <td><?= e($s['phone']) ?></td>
                    <td><?= e($s['grade']) ?></td>
                    <td><?= e(ucfirst((string)$s['sex'])) ?></td>
                    <td><?= (int)$s['enrolled'] ?></td>
                    <td>
                        <form method="post" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_active">
                            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                            <button class="btn btn-sm <?= $s['is_active'] ? 'btn-ghost' : 'btn-primary' ?>"><?= $s['is_active'] ? 'Active' : 'Blocked' ?></button>
                        </form>
                    </td>
                    <td>
                        <?php if ($exams): ?>
                        <form method="post" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="enroll">
                            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                            <select name="exam_id" class="sm-select">
                                <?php foreach ($exams as $ex): ?>
                                    <option value="<?= (int)$ex['id'] ?>"><?= e(mb_strimwidth($ex['title'], 0, 24, '…')) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-primary">Enroll</button>
                        </form>
                        <?php else: ?><span class="muted">No exams</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
