<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Home';

$exams = db()->query(
    'SELECT e.*, (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) AS question_count
     FROM exams e WHERE e.is_published = 1 ORDER BY e.created_at DESC'
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-text">
        <h1>Learn. Practice. <span>Get Certified.</span></h1>
        <p><?= e(SITE_TAGLINE) ?>. Take timed, secure online exams, access study notes, and track your results — all in one place.</p>
        <div class="hero-actions">
            <?php if (!is_logged_in()): ?>
                <a class="btn btn-primary btn-lg" href="<?= e(url('register.php')) ?>">Get started</a>
                <a class="btn btn-ghost btn-lg" href="<?= e(url('login.php')) ?>">I have an account</a>
            <?php else: ?>
                <a class="btn btn-primary btn-lg" href="<?= e(url('dashboard.php')) ?>">Go to dashboard</a>
            <?php endif; ?>
        </div>
        <ul class="hero-points">
            <li>Timed multiple-choice exams</li>
            <li>Anti-cheating protection</li>
            <li>Instant results &amp; analytics</li>
        </ul>
    </div>
    <div class="hero-card">
        <div class="hero-card-row"><span>Active exams</span><strong><?= count($exams) ?></strong></div>
        <div class="hero-card-row"><span>Secure</span><strong>Anti-cheat</strong></div>
        <div class="hero-card-row"><span>Format</span><strong>Multiple choice</strong></div>
    </div>
</section>

<section id="exams" class="section">
    <h2 class="section-title">Available exams</h2>
    <?php if (!$exams): ?>
        <p class="muted">No exams have been published yet. Please check back soon.</p>
    <?php else: ?>
        <div class="card-grid">
            <?php foreach ($exams as $exam): ?>
                <article class="exam-card">
                    <div class="exam-card-top">
                        <h3><?= e($exam['title']) ?></h3>
                        <span class="badge"><?= $exam['price'] > 0 ? e(money((float)$exam['price'])) : 'Free' ?></span>
                    </div>
                    <p class="muted"><?= e(mb_strimwidth((string)$exam['description'], 0, 110, '…')) ?></p>
                    <ul class="exam-meta">
                        <li><?= (int)$exam['duration_minutes'] ?> min</li>
                        <li><?= (int)$exam['question_count'] ?> questions</li>
                        <li>Pass <?= (int)$exam['pass_percent'] ?>%</li>
                    </ul>
                    <a class="btn btn-primary btn-block" href="<?= e(url('exam.php?id=' . (int)$exam['id'])) ?>">View exam</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
