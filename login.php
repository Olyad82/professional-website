<?php
require_once __DIR__ . '/includes/functions.php';
start_secure_session();
if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'dashboard.php');
}
$pageTitle = 'Login';
$errors = [];
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $phone    = clean('phone');
    $password = (string) ($_POST['password'] ?? '');

    if ($phone === '' || $password === '') {
        $errors[] = 'Please enter your phone number and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE phone = ? AND is_active = 1');
        $stmt->execute([$phone]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            // Transparent upgrade of password hash if needed.
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $up = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $up->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
            login_user($user);
            log_security('login', 'User logged in: ' . $phone);
            flash('Welcome back, ' . explode(' ', $user['full_name'])[0] . '!');
            redirect($user['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
        } else {
            log_security('login_failed', 'Failed login for phone: ' . $phone);
            $errors[] = 'Invalid phone number or password.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <h1>Welcome back</h1>
        <p class="muted">Log in to continue.</p>
        <?php foreach ($errors as $err): ?>
            <div class="flash flash-error"><?= e($err) ?></div>
        <?php endforeach; ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <label>Phone number
                <input type="text" name="phone" value="<?= e($phone) ?>" required autofocus>
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <button class="btn btn-primary btn-block" type="submit">Log in</button>
        </form>
        <p class="auth-alt">No account yet? <a href="<?= e(url('register.php')) ?>">Register</a></p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
