<?php
/**
 * AJAX endpoint used by the exam runner to log anti-cheat events and track
 * the number of warnings on an attempt.
 */
require_once __DIR__ . '/includes/functions.php';
start_secure_session();
header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}

$attemptId = (int) ($_POST['attempt_id'] ?? 0);
$eventType = substr((string) ($_POST['event_type'] ?? 'unknown'), 0, 60);
$detail    = substr((string) ($_POST['detail'] ?? ''), 0, 255);
$u = current_user();

// Validate the attempt belongs to this user and is active.
$stmt = db()->prepare('SELECT * FROM attempts WHERE id = ? AND user_id = ?');
$stmt->execute([$attemptId, $u['id']]);
$attempt = $stmt->fetch();
if (!$attempt) {
    http_response_code(404);
    echo json_encode(['ok' => false]);
    exit;
}

log_security($eventType, $detail, $attemptId);

$cheatEvents = ['tab_switch', 'window_blur', 'fullscreen_exit', 'copy_attempt', 'paste_attempt', 'context_menu'];
$warnings = (int) $attempt['cheat_warnings'];
if (in_array($eventType, $cheatEvents, true) && $attempt['status'] === 'in_progress') {
    $warnings++;
    $upd = db()->prepare('UPDATE attempts SET cheat_warnings = ? WHERE id = ?');
    $upd->execute([$warnings, $attemptId]);
}

echo json_encode([
    'ok'        => true,
    'warnings'  => $warnings,
    'max'       => (int) MAX_CHEAT_WARNINGS,
    'terminate' => $warnings >= (int) MAX_CHEAT_WARNINGS,
]);
