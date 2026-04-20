<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

require_guest();

$form = [
    'name' => '',
    'email' => '',
];
$error = null;

if (is_post()) {
    verify_csrf();

    $form = [
        'name' => trim((string) ($_POST['name'] ?? '')),
        'email' => trim((string) ($_POST['email'] ?? '')),
    ];
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    $result = register_user($form['name'], $form['email'], $password, $confirm);

    if ($result['success']) {
        flash('success', $result['message']);
        redirect('login.php');
    }

    $error = $result['message'];
}

$pageTitle = 'Register';
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-grid">
    <section class="form-card">
        <h2>Create your account</h2>
        <p class="helper-text">Customers can register, log in, manage a database-backed cart, and track order history from their account.</p>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <span><?= e($error); ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('register.php')); ?>">
            <?= csrf_field(); ?>

            <div class="field">
                <label for="name">Full name</label>
                <input id="name" name="name" value="<?= e($form['name']); ?>" required>
            </div>

            <div class="field">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" value="<?= e($form['email']); ?>" required>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required>
            </div>

            <div class="field">
                <label for="confirm_password">Confirm password</label>
                <input id="confirm_password" type="password" name="confirm_password" required>
            </div>

            <button class="btn btn-primary" type="submit">Register</button>
        </form>
    </section>

    <aside class="summary-card">
        <h3>Security built in</h3>
        <ul>
            <li><span>Password hashing</span><span>Enabled</span></li>
            <li><span>Prepared statements</span><span>Enabled</span></li>
            <li><span>CSRF protection</span><span>Enabled</span></li>
        </ul>
        <div class="summary-total">
            <span>Already registered?</span>
            <a href="<?= e(url('login.php')); ?>">Log in</a>
        </div>
    </aside>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
