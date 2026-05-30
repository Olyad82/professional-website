<?php
/**
 * Protected download for notes. Only the admin or a student with an approved
 * enrollment for the related exam may download.
 */
require_once __DIR__ . '/includes/functions.php';
start_secure_session();
require_login();
$u = current_user();

$noteId = (int) clean('note', 'get');
$stmt = db()->prepare('SELECT * FROM notes WHERE id = ?');
$stmt->execute([$noteId]);
$note = $stmt->fetch();
if (!$note) {
    http_response_code(404);
    die('Note not found.');
}

// Access check.
$allowed = is_admin();
if (!$allowed) {
    if ($note['exam_id'] === null) {
        // General notes require any approved enrollment.
        $chk = db()->prepare('SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND status = "approved"');
        $chk->execute([$u['id']]);
        $allowed = (int) $chk->fetchColumn() > 0;
    } else {
        $allowed = enrollment_status((int)$u['id'], (int)$note['exam_id']) === 'approved';
    }
}
if (!$allowed) {
    http_response_code(403);
    die('You do not have access to this file.');
}

$path = realpath(__DIR__ . '/' . $note['file_path']);
$base = realpath(UPLOAD_DIR);
if ($path === false || $base === false || strpos($path, $base) !== 0 || !is_file($path)) {
    http_response_code(404);
    die('File missing.');
}

log_security('note_download', 'Note #' . $noteId, null);

header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($note['file_name']) . '"');
header('Content-Length: ' . filesize($path));
header('Cache-Control: private');
readfile($path);
exit;
