<?php
require_once __DIR__ . '/includes/functions.php';
start_secure_session();
log_security('logout', 'User logged out');
logout_user();
start_secure_session();
flash('You have been logged out.');
redirect('login.php');
