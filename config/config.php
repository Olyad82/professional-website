<?php
/**
 * Application configuration.
 *
 * EDIT THE DATABASE SETTINGS BELOW after creating your MySQL database on
 * InfinityFree (Control Panel -> MySQL Databases). The values look like:
 *   DB host: sqlXXX.infinityfree.com
 *   DB name: epiz_XXXXXXXX_examdb
 *   DB user: epiz_XXXXXXXX
 *   DB pass: (the password you set)
 */

// ---------------------------------------------------------------------------
// Database connection settings
// ---------------------------------------------------------------------------
define('DB_HOST', getenv('EXAM_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('EXAM_DB_NAME') ?: 'exam_system');
define('DB_USER', getenv('EXAM_DB_USER') ?: 'root');
define('DB_PASS', getenv('EXAM_DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// ---------------------------------------------------------------------------
// Site settings
// ---------------------------------------------------------------------------
define('SITE_NAME', 'ExamPro');
define('SITE_TAGLINE', 'Online Examination & Learning Platform');

// Currency shown next to exam prices.
define('CURRENCY', 'ETB');

// Default number of allowed anti-cheat warnings before an exam is auto-submitted.
define('MAX_CHEAT_WARNINGS', 3);

// Maximum upload size for notes / payment proofs, in bytes (8 MB default).
define('MAX_UPLOAD_BYTES', 8 * 1024 * 1024);

// Allowed extensions for uploaded notes.
$GLOBALS['ALLOWED_NOTE_EXT']    = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'zip', 'png', 'jpg', 'jpeg'];
// Allowed extensions for payment proof screenshots.
$GLOBALS['ALLOWED_PROOF_EXT']   = ['png', 'jpg', 'jpeg', 'pdf'];

// ---------------------------------------------------------------------------
// Base URL helper. Auto-detects the folder the app is installed in so the same
// code works whether it lives in the web root or a sub-folder.
// ---------------------------------------------------------------------------
if (!defined('BASE_URL')) {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    // Strip trailing /admin so links from the admin area resolve to the site root.
    $scriptDir = preg_replace('#/admin/?$#', '', $scriptDir);
    $scriptDir = rtrim($scriptDir, '/');
    define('BASE_URL', $scriptDir === '' ? '/' : $scriptDir . '/');
}

define('UPLOAD_DIR', __DIR__ . '/../uploads');

// Show errors only in local development. Set EXAM_DEBUG=1 to enable.
if (getenv('EXAM_DEBUG') === '1') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
}

date_default_timezone_set(getenv('EXAM_TZ') ?: 'Africa/Addis_Ababa');
