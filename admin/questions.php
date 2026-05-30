<?php
$activeNav = 'exams';
$pageTitle = 'Questions';
require __DIR__ . '/../includes/admin_header.php';

$examId = (int) clean('exam', 'get');
$stmt = db()->prepare('SELECT * FROM exams WHERE id = ?');
$stmt->execute([$examId]);
$exam = $stmt->fetch();
if (!$exam) {
    flash('Exam not found.', 'error');
    redirect('admin/exams.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $qid = (int) ($_POST['qid'] ?? 0);
        $del = db()->prepare('DELETE FROM questions WHERE id = ? AND exam_id = ?');
        $del->execute([$qid, $examId]);
        flash('Question deleted.');
        redirect('admin/questions.php?exam=' . $examId);
    } elseif ($action === 'add') {
        $qtext = clean('question_text');
        $a = clean('option_a'); $b = clean('option_b');
        $c = clean('option_c'); $d = clean('option_d');
        $correct = clean('correct_option');
        $marks = max(1, (int) clean('marks'));
        if ($qtext === '' || $a === '' || $b === '') {
            $errors[] = 'Question text and at least options A and B are required.';
        }
        if (!in_array($correct, ['a', 'b', 'c', 'd'], true)) {
            $errors[] = 'Select the correct option.';
        }
        if (($correct === 'c' && $c === '') || ($correct === 'd' && $d === '')) {
            $errors[] = 'The correct option cannot be an empty choice.';
        }
        if (!$errors) {
            $order = (int) db()->query('SELECT COALESCE(MAX(sort_order),0)+1 FROM questions WHERE exam_id = ' . $examId)->fetchColumn();
            $ins = db()->prepare(
                'INSERT INTO questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_option, marks, sort_order)
                 VALUES (?,?,?,?,?,?,?,?,?)'
            );
            $ins->execute([$examId, $qtext, $a, $b, $c ?: null, $d ?: null, $correct, $marks, $order]);
            flash('Question added.');
            redirect('admin/questions.php?exam=' . $examId);
        }
    }
}

$questions = db()->prepare('SELECT * FROM questions WHERE exam_id = ? ORDER BY sort_order, id');
$questions->execute([$examId]);
$questions = $questions->fetchAll();
?>
<div class="card-head">
    <h2>Questions — <?= e($exam['title']) ?></h2>
    <a class="btn btn-ghost" href="<?= e(url('admin/exam_edit.php?id=' . $examId)) ?>">Exam settings</a>
</div>

<div class="card">
    <h3>Add a question</h3>
    <?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <label>Question<textarea name="question_text" rows="2" required></textarea></label>
        <div class="form-row">
            <label>Option A<input type="text" name="option_a" required></label>
            <label>Option B<input type="text" name="option_b" required></label>
        </div>
        <div class="form-row">
            <label>Option C <span class="muted">(optional)</span><input type="text" name="option_c"></label>
            <label>Option D <span class="muted">(optional)</span><input type="text" name="option_d"></label>
        </div>
        <div class="form-row">
            <label>Correct option
                <select name="correct_option" required>
                    <option value="a">A</option><option value="b">B</option>
                    <option value="c">C</option><option value="d">D</option>
                </select>
            </label>
            <label>Marks<input type="number" name="marks" min="1" value="1"></label>
        </div>
        <button class="btn btn-primary" type="submit">Add question</button>
    </form>
</div>

<div class="card">
    <h3><?= count($questions) ?> question(s)</h3>
    <?php if (!$questions): ?>
        <p class="muted">No questions yet.</p>
    <?php else: ?>
        <?php foreach ($questions as $i => $q): ?>
            <div class="qrow">
                <div>
                    <strong>Q<?= $i + 1 ?>.</strong> <?= e($q['question_text']) ?>
                    <div class="qopts">
                        <?php foreach (['a','b','c','d'] as $l):
                            if ($q['option_' . $l] === null || $q['option_' . $l] === '') continue; ?>
                            <span class="<?= $q['correct_option'] === $l ? 'opt-correct' : '' ?>">
                                <?= strtoupper($l) ?>: <?= e($q['option_' . $l]) ?>
                            </span>
                        <?php endforeach; ?>
                        <span class="muted">(<?= (int)$q['marks'] ?> mark)</span>
                    </div>
                </div>
                <form method="post" class="inline" onsubmit="return confirm('Delete this question?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="qid" value="<?= (int)$q['id'] ?>">
                    <button class="btn btn-sm btn-danger">Delete</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
