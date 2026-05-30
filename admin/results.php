<?php
$activeNav = 'results';
$pageTitle = 'Results';
require __DIR__ . '/../includes/admin_header.php';

$examFilter = (int) clean('exam', 'get');
$sql =
    'SELECT a.*, u.full_name, u.phone, ex.title FROM attempts a
     JOIN users u ON u.id = a.user_id JOIN exams ex ON ex.id = a.exam_id
     WHERE a.status <> "in_progress"';
$params = [];
if ($examFilter) {
    $sql .= ' AND a.exam_id = ?';
    $params[] = $examFilter;
}
$sql .= ' ORDER BY a.submitted_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$exams = db()->query('SELECT id, title FROM exams ORDER BY title')->fetchAll();
?>
<div class="card-head">
    <h2>Exam results</h2>
    <form method="get" class="inline">
        <select name="exam" class="sm-select" onchange="this.form.submit()">
            <option value="0">All exams</option>
            <?php foreach ($exams as $ex): ?>
                <option value="<?= (int)$ex['id'] ?>" <?= $examFilter === (int)$ex['id'] ? 'selected' : '' ?>><?= e($ex['title']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>
<div class="card">
    <?php if (!$rows): ?>
        <p class="muted">No results found.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Student</th><th>Exam</th><th>Score</th><th>%</th><th>Result</th><th>Warnings</th><th>Submitted</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['full_name']) ?><br><span class="muted"><?= e($r['phone']) ?></span></td>
                    <td><?= e($r['title']) ?></td>
                    <td><?= (int)$r['score'] ?>/<?= (int)$r['total_marks'] ?></td>
                    <td><?= number_format((float)$r['percent'], 1) ?>%</td>
                    <td><span class="badge <?= $r['passed'] ? 'badge-approved' : 'badge-rejected' ?>"><?= $r['passed'] ? 'Pass' : 'Fail' ?></span></td>
                    <td><?= (int)$r['cheat_warnings'] ? '<span class="badge badge-rejected">' . (int)$r['cheat_warnings'] . '</span>' : '0' ?></td>
                    <td><?= e($r['submitted_at']) ?></td>
                    <td><a class="btn btn-sm btn-ghost" href="<?= e(url('result_view.php?attempt=' . (int)$r['id'])) ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
