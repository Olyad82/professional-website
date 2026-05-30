<?php
require_once __DIR__ . '/functions.php';
start_secure_session();
send_security_headers();
$pageTitle = $pageTitle ?? SITE_NAME;
$u = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> &middot; <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container nav">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <span class="brand-mark">E</span>
            <span class="brand-text"><?= e(SITE_NAME) ?></span>
        </a>
        <nav class="nav-links">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <a href="<?= e(url('index.php')) ?>#exams">Exams</a>
            <?php if ($u): ?>
                <?php if ($u['role'] === 'admin'): ?>
                    <a href="<?= e(url('admin/index.php')) ?>">Admin</a>
                <?php endif; ?>
                <a href="<?= e(url('dashboard.php')) ?>">Dashboard</a>
                <span class="nav-user">Hi, <?= e(explode(' ', $u['full_name'])[0]) ?></span>
                <a class="btn btn-ghost" href="<?= e(url('logout.php')) ?>">Logout</a>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>">Login</a>
                <a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container page">
    <?php foreach (get_flashes() as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
