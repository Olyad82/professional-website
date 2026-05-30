<?php
$activeNav = 'exams';
require __DIR__ . '/../includes/admin_header.php';

$id = (int) clean('id', 'get');
$exam = null;
if ($id) {
    $stmt = db()->prepare('SELECT * FROM exams WHERE id = ?');
    $stmt->execute([$id]);
    $exam = $stmt->fetch();
}
$pageTitle = $exam ? 'Edit exam' : 'New exam';

$errors = [];
$data = $exam ?: [
    'title' => '', 'description' => '', 'grade' => '', 'duration_minutes' => 30,
    'pass_percent' => 50, 'price' => 0, 'shuffle_questions' => 1, 'shuffle_options' => 1,
    'max_attempts' => 1, 'is_published' => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data['title']            = clean('title');
    $data['description']      = clean('description');
    $data['grade']            = clean('grade');
    $data['duration_minutes'] = max(1, (int) clean('duration_minutes'));
    $data['pass_percent']     = min(100, max(0, (int) clean('pass_percent')));
    $data['price']            = max(0, (float) clean('price'));
    $data['max_attempts']     = max(1, (int) clean('max_attempts'));
    $data['shuffle_questions']= isset($_POST['shuffle_questions']) ? 1 : 0;
    $data['shuffle_options']  = isset($_POST['shuffle_options']) ? 1 : 0;
    $data['is_published']     = isset($_POST['is_published']) ? 1 : 0;

    if ($data['title'] === '') {
        $errors[] = 'Title is required.';
    }
    if (!$errors) {
        if ($exam) {
            $stmt = db()->prepare(
                'UPDATE exams SET title=?, description=?, grade=?, duration_minutes=?, pass_percent=?,
                 price=?, shuffle_questions=?, shuffle_options=?, max_attempts=?, is_published=? WHERE id=?'
            );
            $stmt->execute([
                $data['title'], $data['description'], $data['grade'], $data['duration_minutes'],
                $data['pass_percent'], $data['price'], $data['shuffle_questions'], $data['shuffle_options'],
                $data['max_attempts'], $data['is_published'], $id,
            ]);
            flash('Exam updated.');
            redirect('admin/questions.php?exam=' . $id);
        } else {
            $stmt = db()->prepare(
                'INSERT INTO exams (title, description, grade, duration_minutes, pass_percent, price,
                 shuffle_questions, shuffle_options, max_attempts, is_published, created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([
                $data['title'], $data['description'], $data['grade'], $data['duration_minutes'],
                $data['pass_percent'], $data['price'], $data['shuffle_questions'], $data['shuffle_options'],
                $data['max_attempts'], $data['is_published'], current_user()['id'],
            ]);
            $newId = (int) db()->lastInsertId();
            flash('Exam created. Now add questions.');
            redirect('admin/questions.php?exam=' . $newId);
        }
    }
}
?>
<div class="card-head"><h2><?= e($pageTitle) ?></h2><a class="btn btn-ghost" href="<?= e(url('admin/exams.php')) ?>">Back</a></div>
<div class="card">
    <?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label>Title<input type="text" name="title" value="<?= e($data['title']) ?>" required></label>
        <label>Description<textarea name="description" rows="3"><?= e($data['description']) ?></textarea></label>
        <div class="form-row">
            <label>Grade / level<input type="text" name="grade" value="<?= e($data['grade']) ?>" placeholder="e.g. Grade 10"></label>
            <label>Duration (minutes)<input type="number" name="duration_minutes" min="1" value="<?= (int)$data['duration_minutes'] ?>"></label>
        </div>
        <div class="form-row">
            <label>Pass percent<input type="number" name="pass_percent" min="0" max="100" value="<?= (int)$data['pass_percent'] ?>"></label>
            <label>Price (<?= e(CURRENCY) ?>, 0 = free)<input type="number" step="0.01" min="0" name="price" value="<?= e((string)$data['price']) ?>"></label>
        </div>
        <div class="form-row">
            <label>Max attempts<input type="number" name="max_attempts" min="1" value="<?= (int)$data['max_attempts'] ?>"></label>
        </div>
        <div class="check-row">
            <label class="check"><input type="checkbox" name="shuffle_questions" <?= $data['shuffle_questions'] ? 'checked' : '' ?>> Shuffle questions</label>
            <label class="check"><input type="checkbox" name="shuffle_options" <?= $data['shuffle_options'] ? 'checked' : '' ?>> Shuffle options</label>
            <label class="check"><input type="checkbox" name="is_published" <?= $data['is_published'] ? 'checked' : '' ?>> Published</label>
        </div>
        <button class="btn btn-primary" type="submit"><?= $exam ? 'Save changes' : 'Create exam' ?></button>
    </form>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
