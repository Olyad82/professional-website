<?php
require_once __DIR__ . '/includes/functions.php';
start_secure_session();
require_login();
$u = current_user();

$attemptId = (int) clean('attempt', 'get');
$stmt = db()->prepare(
    'SELECT a.*, ex.title, ex.pass_percent FROM attempts a
     JOIN exams ex ON ex.id = a.exam_id WHERE a.id = ?'
);
$stmt->execute([$attemptId]);
$attempt = $stmt->fetch();

// Students can only see their own; admins can see any.
if (!$attempt || (!is_admin() && $attempt['user_id'] != $u['id'])) {
    http_response_code(404);
    redirect('dashboard.php');
}

$pageTitle = 'Result';

// Detailed breakdown.
$detail = db()->prepare(
    'SELECT q.question_text, q.option_a, q.option_b, q.option_c, q.option_d,
            q.correct_option, q.marks, an.selected_option, an.is_correct
     FROM answers an JOIN questions q ON q.id = an.question_id
     WHERE an.attempt_id = ? ORDER BY q.sort_order, q.id'
);
$detail->execute([$attemptId]);
$rows = $detail->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<div class="result-hero <?= $attempt['passed'] ? 'pass' : 'fail' ?>">
    <div>
        <p class="muted">Result for</p>
        <h1><?= e($attempt['title']) ?></h1>
    </div>
    <div class="result-score">
        <div class="result-percent"><?= number_format((float)$attempt['percent'], 1) ?>%</div>
        <div class="muted"><?= (int)$attempt['score'] ?> / <?= (int)$attempt['total_marks'] ?> marks</div>
        <span class="badge <?= $attempt['passed'] ? 'badge-approved' : 'badge-rejected' ?>">
            <?= $attempt['passed'] ? 'Passed' : 'Failed' ?>
        </span>
    </div>
</div>

<?php if ((int)$attempt['cheat_warnings'] > 0): ?>
    <div class="flash flash-error">This attempt recorded <?= (int)$attempt['cheat_warnings'] ?> anti-cheat warning(s).</div>
<?php endif; ?>

<section class="section">
    <h2>Answer review</h2>
    <?php foreach ($rows as $i => $r): ?>
        <article class="review-card <?= $r['is_correct'] ? 'correct' : 'incorrect' ?>">
            <h3>Q<?= $i + 1 ?>. <?= nl2br(e($r['question_text'])) ?></h3>
            <ul class="review-opts">
                <?php foreach (['a', 'b', 'c', 'd'] as $letter):
                    if ($r['option_' . $letter] === null || $r['option_' . $letter] === '') { continue; }
                    $isCorrect = ($letter === $r['correct_option']);
                    $isChosen  = ($letter === $r['selected_option']);
                    $cls = $isCorrect ? 'opt-correct' : ($isChosen ? 'opt-wrong' : '');
                    ?>
                    <li class="<?= $cls ?>">
                        <strong><?= strtoupper($letter) ?>.</strong> <?= e($r['option_' . $letter]) ?>
                        <?php if ($isCorrect): ?><span class="tag">Correct answer</span><?php endif; ?>
                        <?php if ($isChosen && !$isCorrect): ?><span class="tag tag-wrong">Your answer</span><?php endif; ?>
                        <?php if ($isChosen && $isCorrect): ?><span class="tag">Your answer</span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
                <?php if (!$r['selected_option']): ?>
                    <li class="muted">Not answered</li>
                <?php endif; ?>
            </ul>
        </article>
    <?php endforeach; ?>
</section>
<a class="btn btn-ghost" href="<?= e(url(is_admin() ? 'admin/results.php' : 'dashboard.php')) ?>">Back</a>
<?php require __DIR__ . '/includes/footer.php'; ?>
