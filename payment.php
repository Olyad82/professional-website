<?php
require_once __DIR__ . '/includes/functions.php';
start_secure_session();
require_login();
if (is_admin()) {
    redirect('admin/index.php');
}

$examId = (int) clean('exam', 'get');
$stmt = db()->prepare('SELECT * FROM exams WHERE id = ? AND is_published = 1');
$stmt->execute([$examId]);
$exam = $stmt->fetch();
if (!$exam) {
    redirect('dashboard.php');
}
$pageTitle = 'Payment';
$u = current_user();
$errors = [];

// Ensure there is an enrollment record (pending).
if (!enrollment_status((int)$u['id'], $examId)) {
    $ins = db()->prepare('INSERT INTO enrollments (user_id, exam_id, status) VALUES (?, ?, "pending")');
    $ins->execute([$u['id'], $examId]);
}

$existing = db()->prepare('SELECT * FROM payments WHERE user_id = ? AND exam_id = ? ORDER BY created_at DESC LIMIT 1');
$existing->execute([$u['id'], $examId]);
$existing = $existing->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $method    = clean('method');
    $reference = clean('reference');
    $proofPath = null;
    try {
        $upload = handle_upload($_FILES['proof'] ?? [], $GLOBALS['ALLOWED_PROOF_EXT'], 'payments');
        if ($upload) {
            $proofPath = $upload['path'];
        }
    } catch (RuntimeException $ex) {
        $errors[] = $ex->getMessage();
    }
    if ($method === '') {
        $errors[] = 'Please select a payment method.';
    }
    if ($reference === '' && !$proofPath) {
        $errors[] = 'Please provide a transaction reference or upload a payment screenshot.';
    }
    if (!$errors) {
        $ins = db()->prepare(
            'INSERT INTO payments (user_id, exam_id, amount, method, reference, proof_path, status)
             VALUES (?, ?, ?, ?, ?, ?, "pending")'
        );
        $ins->execute([$u['id'], $examId, $exam['price'], $method, $reference, $proofPath]);
        log_security('payment_submitted', 'Payment submitted for exam #' . $examId);
        flash('Payment submitted. An administrator will review and approve your access shortly.');
        redirect('exam.php?id=' . $examId);
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <h1>Complete payment</h1>
        <p class="muted"><?= e($exam['title']) ?> — <strong><?= e(money((float)$exam['price'])) ?></strong></p>

        <div class="flash flash-info">
            Pay using one of the accepted methods below, then submit your transaction
            reference and/or a screenshot. An admin will verify and approve access.
        </div>

        <?php if ($existing): ?>
            <div class="flash flash-<?= $existing['status'] === 'approved' ? 'success' : ($existing['status'] === 'rejected' ? 'error' : 'info') ?>">
                Your latest payment is <strong><?= e($existing['status']) ?></strong>.
            </div>
        <?php endif; ?>

        <?php foreach ($errors as $err): ?>
            <div class="flash flash-error"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <label>Payment method
                <select name="method" required>
                    <option value="">Select…</option>
                    <option value="Telebirr">Telebirr</option>
                    <option value="CBE">CBE / Bank transfer</option>
                    <option value="Chapa">Chapa</option>
                    <option value="Cash">Cash</option>
                    <option value="Other">Other</option>
                </select>
            </label>
            <label>Transaction reference / number
                <input type="text" name="reference" placeholder="e.g. TX123456789">
            </label>
            <label>Payment screenshot <span class="muted">(optional)</span>
                <input type="file" name="proof" accept=".png,.jpg,.jpeg,.pdf">
            </label>
            <button class="btn btn-primary btn-block" type="submit">Submit payment</button>
        </form>
        <p class="auth-alt"><a href="<?= e(url('exam.php?id=' . $examId)) ?>">Back to exam</a></p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
