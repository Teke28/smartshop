<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    logout_user();
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

flash('success', 'You have been logged out.');
redirect('login.php');
