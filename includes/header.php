<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'SmartShop';
$user = current_user();
$alertSuccess = flash('success');
$alertError = flash('error');
$currentScript = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()); ?>">
    <title><?= e(page_title($pageTitle)); ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')); ?>">
</head>
<body
    data-cart-endpoint="<?= e(url('api/cart.php')); ?>"
    data-search-endpoint="<?= e(url('api/search.php')); ?>"
    data-authenticated="<?= is_logged_in() ? 'true' : 'false'; ?>"
>
<div class="page-shell">
    <header class="site-header">
        <div class="container nav-wrap">
            <a class="brand-mark" href="<?= e(url('index.php')); ?>">
                <span class="brand-kicker">Modern Commerce</span>
                <strong>SmartShop</strong>
            </a>

            <button class="menu-toggle" type="button" data-menu-toggle aria-label="Toggle menu">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <nav class="site-nav" data-site-nav>
                <a href="<?= e(url('index.php')); ?>" class="<?= $currentScript === 'index.php' ? 'active' : ''; ?>">Home</a>
                <a href="<?= e(url('index.php#catalog')); ?>">Shop</a>
                <?php if ($user): ?>
                    <a href="<?= e(url('orders.php')); ?>" class="<?= $currentScript === 'orders.php' ? 'active' : ''; ?>">My Orders</a>
                <?php endif; ?>
                <?php if (is_admin()): ?>
                    <a href="<?= e(url('admin/dashboard.php')); ?>" class="<?= str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') ? 'active' : ''; ?>">Admin</a>
                <?php endif; ?>
            </nav>

            <div class="nav-actions">
                <a class="cart-link" href="<?= e(url('cart.php')); ?>">
                    Cart
                    <span class="cart-badge" data-cart-count><?= cart_count(); ?></span>
                </a>
                <?php if ($user): ?>
                    <span class="user-chip"><?= e($user['name']); ?></span>
                    <a class="btn btn-outline btn-small" href="<?= e(url('logout.php')); ?>">Logout</a>
                <?php else: ?>
                    <a class="btn btn-ghost btn-small" href="<?= e(url('login.php')); ?>">Login</a>
                    <a class="btn btn-primary btn-small" href="<?= e(url('register.php')); ?>">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="page-content">
        <div class="container">
            <?php if ($alertSuccess): ?>
                <div class="alert alert-success" data-dismissible>
                    <span><?= e($alertSuccess); ?></span>
                    <button type="button" aria-label="Dismiss">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($alertError): ?>
                <div class="alert alert-error" data-dismissible>
                    <span><?= e($alertError); ?></span>
                    <button type="button" aria-label="Dismiss">&times;</button>
                </div>
            <?php endif; ?>
        </div>
