<?php
$activeNav = 'notes';
$pageTitle = 'Notes';
require __DIR__ . '/../includes/admin_header.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $sel = db()->prepare('SELECT file_path FROM notes WHERE id = ?');
        $sel->execute([$id]);
        $row = $sel->fetch();
        if ($row) {
            $abs = __DIR__ . '/../' . $row['file_path'];
            if (is_file($abs)) { @unlink($abs); }
            db()->prepare('DELETE FROM notes WHERE id = ?')->execute([$id]);
            flash('Note deleted.');
        }
        redirect('admin/notes.php');
    } elseif ($action === 'add') {
        $title = clean('title');
        $desc = clean('description');
        $examId = (int) clean('exam_id');
        if ($title === '') { $errors[] = 'Title is required.'; }
        try {
            $upload = handle_upload($_FILES['file'] ?? [], $GLOBALS['ALLOWED_NOTE_EXT'], 'notes');
            if (!$upload) { $errors[] = 'Please choose a file to upload.'; }
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
            $upload = null;
        }
        if (!$errors && $upload) {
            $ins = db()->prepare(
                'INSERT INTO notes (exam_id, title, description, file_path, file_name, uploaded_by)
                 VALUES (?,?,?,?,?,?)'
            );
            $ins->execute([
                $examId ?: null, $title, $desc, $upload['path'], $upload['original'], current_user()['id'],
            ]);
            flash('Note uploaded.');
            redirect('admin/notes.php');
        }
    }
}

$exams = db()->query('SELECT id, title FROM exams ORDER BY title')->fetchAll();
$notes = db()->query(
    'SELECT n.*, ex.title AS exam_title FROM notes n LEFT JOIN exams ex ON ex.id = n.exam_id ORDER BY n.created_at DESC'
)->fetchAll();
?>
<div class="card">
    <h3>Upload note / material</h3>
    <?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <label>Title<input type="text" name="title" required></label>
        <label>Description<input type="text" name="description"></label>
        <label>Attach to exam <span class="muted">(optional — leave as "General")</span>
            <select name="exam_id">
                <option value="0">General (all enrolled students)</option>
                <?php foreach ($exams as $ex): ?>
                    <option value="<?= (int)$ex['id'] ?>"><?= e($ex['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>File<input type="file" name="file" required></label>
        <button class="btn btn-primary" type="submit">Upload</button>
    </form>
</div>

<div class="card">
    <h3>Uploaded notes</h3>
    <?php if (!$notes): ?>
        <p class="muted">No notes uploaded yet.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Title</th><th>Exam</th><th>File</th><th>Uploaded</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($notes as $n): ?>
                <tr>
                    <td><?= e($n['title']) ?></td>
                    <td><?= e($n['exam_title'] ?? 'General') ?></td>
                    <td><a href="<?= e(url('download.php?note=' . (int)$n['id'])) ?>"><?= e($n['file_name']) ?></a></td>
                    <td><?= e($n['created_at']) ?></td>
                    <td>
                        <form method="post" class="inline" onsubmit="return confirm('Delete this note?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                            <button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
