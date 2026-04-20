<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function remember_intended_url(): void
{
    if (empty($_SESSION['intended_url'])) {
        $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'] ?? url('index.php');
    }
}

function pull_intended_url(string $default = 'index.php'): string
{
    $target = $_SESSION['intended_url'] ?? url($default);
    unset($_SESSION['intended_url']);

    return is_string($target) ? $target : url($default);
}

function require_login(): void
{
    if (is_logged_in()) {
        return;
    }

    remember_intended_url();
    flash('error', 'Please log in to continue.');
    redirect('login.php');
}

function require_admin(): void
{
    require_login();

    if (!is_admin()) {
        flash('error', 'Admin access is required for that page.');
        redirect('index.php');
    }
}

function require_guest(): void
{
    if (is_logged_in()) {
        redirect('index.php');
    }
}

function register_user(string $name, string $email, string $password, string $confirmPassword): array
{
    $name = trim($name);
    $email = trim(strtolower($email));
    $errors = [];

    if ($name === '' || strlen($name) < 3) {
        $errors[] = 'Use a name with at least 3 characters.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Choose a password with at least 8 characters.';
    }

    if (!preg_match('/[A-Z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Include at least one uppercase letter and one number in the password.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Password confirmation does not match.';
    }

    if ($errors !== []) {
        return ['success' => false, 'message' => implode(' ', $errors)];
    }

    $existing = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $existing->execute([$email]);

    if ($existing->fetch()) {
        return ['success' => false, 'message' => 'That email address is already registered.'];
    }

    $statement = db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, "user")');
    $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);

    return ['success' => true, 'message' => 'Account created successfully. You can log in now.'];
}

function login_user(string $email, string $password): array
{
    $statement = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $statement->execute([trim(strtolower($email))]);
    $user = $statement->fetch();

    if (!$user || !password_verify($password, (string) $user['password'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];

    return ['success' => true, 'message' => 'Welcome back, ' . $user['name'] . '!'];
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
    }

    session_destroy();
}
