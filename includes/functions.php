<?php
/**
 * Shared helpers: secure sessions, CSRF, auth, escaping, flash messages, logging.
 */
require_once __DIR__ . '/../config/db.php';

// ---------------------------------------------------------------------------
// Secure session bootstrap
// ---------------------------------------------------------------------------
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('EXAMSESSID');
    session_start();

    // Mitigate session fixation: rotate id once per session.
    if (empty($_SESSION['_initiated'])) {
        session_regenerate_id(true);
        $_SESSION['_initiated'] = true;
    }
}

// ---------------------------------------------------------------------------
// Output escaping
// ---------------------------------------------------------------------------
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// ---------------------------------------------------------------------------
// CSRF protection
// ---------------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        die('Invalid or expired form token. Please go back and try again.');
    }
}

// ---------------------------------------------------------------------------
// Flash messages
// ---------------------------------------------------------------------------
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

// ---------------------------------------------------------------------------
// Authentication helpers
// ---------------------------------------------------------------------------
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cached = null;
    if ($cached !== null && $cached['id'] == $_SESSION['user_id']) {
        return $cached;
    }
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? AND is_active = 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    $cached = $user ?: null;
    return $cached;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('Please log in to continue.', 'error');
        redirect('login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        die('Access denied. Administrators only.');
    }
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['_initiated'] = true;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ---------------------------------------------------------------------------
// Validation helpers
// ---------------------------------------------------------------------------
function clean(string $key, string $method = 'post'): string
{
    $src = $method === 'get' ? $_GET : $_POST;
    return trim((string) ($src[$key] ?? ''));
}

function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^[0-9+\-\s]{7,20}$/', $phone);
}

// ---------------------------------------------------------------------------
// File upload helper
// ---------------------------------------------------------------------------
function handle_upload(array $file, array $allowedExt, string $subdir): ?array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed (error code ' . $file['error'] . ').');
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('File is too large. Maximum allowed is ' . round(MAX_UPLOAD_BYTES / 1048576) . ' MB.');
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        throw new RuntimeException('File type not allowed. Allowed: ' . implode(', ', $allowedExt));
    }
    $dir = UPLOAD_DIR . '/' . $subdir;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $safeName = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . '/' . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        // Fallback for CLI/test environments where move_uploaded_file is unavailable.
        if (!rename($file['tmp_name'], $dest)) {
            throw new RuntimeException('Could not save the uploaded file.');
        }
    }
    return [
        'path'     => 'uploads/' . $subdir . '/' . $safeName,
        'original' => $file['name'],
    ];
}

// ---------------------------------------------------------------------------
// Security logging
// ---------------------------------------------------------------------------
function log_security(string $eventType, ?string $detail = null, ?int $attemptId = null): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO security_log (user_id, attempt_id, event_type, detail, ip_address)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $_SESSION['user_id'] ?? null,
            $attemptId,
            $eventType,
            $detail,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        // Never let logging break the request.
    }
}

// ---------------------------------------------------------------------------
// Misc
// ---------------------------------------------------------------------------
function money(float $amount): string
{
    return CURRENCY . ' ' . number_format($amount, 2);
}

function enrollment_status(int $userId, int $examId): ?string
{
    $stmt = db()->prepare('SELECT status FROM enrollments WHERE user_id = ? AND exam_id = ?');
    $stmt->execute([$userId, $examId]);
    $row = $stmt->fetch();
    return $row['status'] ?? null;
}

function send_security_headers(): void
{
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-XSS-Protection: 1; mode=block');
}
