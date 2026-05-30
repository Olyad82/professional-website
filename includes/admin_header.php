<?php
require_once __DIR__ . '/functions.php';
start_secure_session();
send_security_headers();
require_admin();
$pageTitle = $pageTitle ?? 'Admin';
$activeNav = $activeNav ?? '';
$u = current_user();

$navItems = [
    'index'       => ['Dashboard',   'admin/index.php'],
    'exams'       => ['Exams',       'admin/exams.php'],
    'notes'       => ['Notes',       'admin/notes.php'],
    'students'    => ['Students',    'admin/students.php'],
    'enrollments' => ['Enrollments', 'admin/enrollments.php'],
    'payments'    => ['Payments',    'admin/payments.php'],
    'results'     => ['Results',     'admin/results.php'],
    'security'    => ['Security Log','admin/security.php'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> &middot; Admin &middot; <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="sidebar">
        <a class="brand" href="<?= e(url('admin/index.php')) ?>">
            <span class="brand-mark">E</span>
            <span class="brand-text"><?= e(SITE_NAME) ?></span>
        </a>
        <nav class="sidebar-nav">
            <?php foreach ($navItems as $key => $item): ?>
                <a class="<?= $activeNav === $key ? 'active' : '' ?>" href="<?= e(url($item[1])) ?>"><?= e($item[0]) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot">
            <a href="<?= e(url('index.php')) ?>">View site</a>
            <a href="<?= e(url('logout.php')) ?>">Logout</a>
        </div>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar">
            <h1><?= e($pageTitle) ?></h1>
            <span class="nav-user"><?= e($u['full_name']) ?></span>
        </header>
        <div class="admin-content">
            <?php foreach (get_flashes() as $f): ?>
                <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
