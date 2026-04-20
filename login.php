<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

require_guest();

$email = '';
$error = null;

if (is_post()) {
    verify_csrf();

    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $result = login_user($email, $password);

    if ($result['success']) {
        flash('success', $result['message']);
        $target = pull_intended_url(is_admin() ? 'admin/dashboard.php' : 'index.php');
        header('Location: ' . $target);
        exit;
    }

    $error = $result['message'];
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-grid">
    <section class="form-card">
        <h2>Welcome back</h2>
        <p class="helper-text">Log in to manage your cart, place orders, and access the admin dashboard when your account has admin privileges.</p>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <span><?= e($error); ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('login.php')); ?>">
            <?= csrf_field(); ?>

            <div class="field">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" value="<?= e($email); ?>" required>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required>
            </div>

            <button class="btn btn-primary" type="submit">Login</button>
        </form>
    </section>

    <aside class="summary-card">
        <h3>Demo account</h3>
        <ul>
            <li><span>Email</span><strong>smart@smartshop.com</strong></li>
            <li><span>Password</span><strong>smart@123</strong></li>
        </ul>
        <div class="summary-total">
            <span>Need an account?</span>
            <a href="<?= e(url('register.php')); ?>">Create one</a>
        </div>
    </aside>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
