<?php
require_once __DIR__ . '/includes/functions.php';
start_secure_session();
if (is_logged_in()) {
    redirect('dashboard.php');
}
$pageTitle = 'Register';
$errors = [];
$old = ['full_name' => '', 'phone' => '', 'email' => '', 'grade' => '', 'sex' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $old['full_name'] = clean('full_name');
    $old['phone']     = clean('phone');
    $old['email']     = clean('email');
    $old['grade']     = clean('grade');
    $old['sex']       = clean('sex');
    $password         = (string) ($_POST['password'] ?? '');
    $confirm          = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($old['full_name']) < 3) {
        $errors[] = 'Please enter your full name.';
    }
    if (!valid_phone($old['phone'])) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address (or leave it blank).';
    }
    if (!in_array($old['sex'], ['male', 'female', 'other'], true)) {
        $errors[] = 'Please select your sex.';
    }
    if ($old['grade'] === '') {
        $errors[] = 'Please enter your grade.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $exists = db()->prepare('SELECT id FROM users WHERE phone = ?');
        $exists->execute([$old['phone']]);
        if ($exists->fetch()) {
            $errors[] = 'An account with this phone number already exists.';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO users (full_name, phone, email, grade, sex, password_hash, role)
             VALUES (?, ?, ?, ?, ?, ?, "student")'
        );
        $stmt->execute([
            $old['full_name'],
            $old['phone'],
            $old['email'] !== '' ? $old['email'] : null,
            $old['grade'],
            $old['sex'],
            password_hash($password, PASSWORD_DEFAULT),
        ]);
        $userId = (int) db()->lastInsertId();
        log_security('register', 'New student registered: ' . $old['phone']);
        login_user(['id' => $userId]);
        flash('Welcome, ' . $old['full_name'] . '! Your account has been created.');
        redirect('dashboard.php');
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <h1>Create your account</h1>
        <p class="muted">Register to enroll in exams and access study notes.</p>
        <?php foreach ($errors as $err): ?>
            <div class="flash flash-error"><?= e($err) ?></div>
        <?php endforeach; ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <label>Full name
                <input type="text" name="full_name" value="<?= e($old['full_name']) ?>" required>
            </label>
            <label>Phone number
                <input type="text" name="phone" value="<?= e($old['phone']) ?>" placeholder="09xxxxxxxx" required>
            </label>
            <label>Email <span class="muted">(optional)</span>
                <input type="email" name="email" value="<?= e($old['email']) ?>">
            </label>
            <div class="form-row">
                <label>Grade
                    <input type="text" name="grade" value="<?= e($old['grade']) ?>" placeholder="e.g. Grade 10" required>
                </label>
                <label>Sex
                    <select name="sex" required>
                        <option value="">Select…</option>
                        <option value="male"   <?= $old['sex'] === 'male' ? 'selected' : '' ?>>Male</option>
                        <option value="female" <?= $old['sex'] === 'female' ? 'selected' : '' ?>>Female</option>
                        <option value="other"  <?= $old['sex'] === 'other' ? 'selected' : '' ?>>Other</option>
                    </select>
                </label>
            </div>
            <div class="form-row">
                <label>Password
                    <input type="password" name="password" required>
                </label>
                <label>Confirm password
                    <input type="password" name="password_confirm" required>
                </label>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Create account</button>
        </form>
        <p class="auth-alt">Already registered? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
