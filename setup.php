<?php
/**
 * One-time setup: creates the first administrator account.
 * DELETE THIS FILE after you have created your admin account.
 */
require_once __DIR__ . '/includes/functions.php';
start_secure_session();
$pageTitle = 'Setup';
$errors = [];
$done = false;

// If an admin already exists, refuse (prevents re-running).
try {
    $hasAdmin = (int) db()->query('SELECT COUNT(*) FROM users WHERE role = "admin"')->fetchColumn() > 0;
} catch (Throwable $ex) {
    $hasAdmin = false;
    $errors[] = 'Database not reachable or schema not imported yet: ' . $ex->getMessage();
}

if (!$hasAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    verify_csrf();
    $name = clean('full_name');
    $phone = clean('phone');
    $password = (string) ($_POST['password'] ?? '');
    if (mb_strlen($name) < 3)        { $errors[] = 'Enter the administrator name.'; }
    if (!valid_phone($phone))        { $errors[] = 'Enter a valid phone number.'; }
    if (strlen($password) < 8)       { $errors[] = 'Admin password must be at least 8 characters.'; }
    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO users (full_name, phone, sex, password_hash, role)
             VALUES (?, ?, "other", ?, "admin")'
        );
        $stmt->execute([$name, $phone, password_hash($password, PASSWORD_DEFAULT)]);
        $done = true;
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <h1>Initial setup</h1>
        <?php if ($hasAdmin): ?>
            <div class="flash flash-info">An administrator account already exists. For security, please <strong>delete setup.php</strong> from your server.</div>
            <a class="btn btn-primary btn-block" href="<?= e(url('login.php')) ?>">Go to login</a>
        <?php elseif ($done): ?>
            <div class="flash flash-success">Administrator account created! Now <strong>delete setup.php</strong> and log in.</div>
            <a class="btn btn-primary btn-block" href="<?= e(url('login.php')) ?>">Go to login</a>
        <?php else: ?>
            <p class="muted">Create the first administrator account.</p>
            <?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
            <form method="post">
                <?= csrf_field() ?>
                <label>Administrator name<input type="text" name="full_name" required></label>
                <label>Phone (login)<input type="text" name="phone" required></label>
                <label>Password (min 8 chars)<input type="password" name="password" required></label>
                <button class="btn btn-primary btn-block" type="submit">Create admin</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
