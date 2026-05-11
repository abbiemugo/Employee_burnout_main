<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/password_reset.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

if (!csrf_verify($_POST['csrf'] ?? null)) {
    $_SESSION['reset_password_error'] = 'Session expired. Try again.';
    $t = trim((string) ($_POST['token'] ?? ''));
    redirect('reset_password.php' . ($t !== '' ? '?token=' . rawurlencode($t) : ''));
}

$token = trim((string) ($_POST['token'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$confirm = (string) ($_POST['password_confirm'] ?? '');

$query = '';
if ($token !== '') {
    $query = '?token=' . rawurlencode($token);
}

if ($token === '') {
    $_SESSION['reset_password_error'] = 'Invalid or missing recovery link.';
    redirect('login.php');
}

if (strlen($password) < 8) {
    $_SESSION['reset_password_error'] = 'Password must be at least 8 characters.';
    redirect('reset_password.php' . $query);
}

if (!hash_equals($password, $confirm)) {
    $_SESSION['reset_password_error'] = 'Passwords do not match.';
    redirect('reset_password.php' . $query);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
if ($hash === '') {
    $_SESSION['reset_password_error'] = 'Could not hash password.';
    redirect('reset_password.php' . $query);
}

if (!password_reset_apply_new_password($conn, $hash, $token)) {
    $_SESSION['reset_password_error'] =
        'This link is invalid or has expired. Please request another reset from the sign-in page.';
    redirect('login.php');
}

$_SESSION['login_notice'] = 'Your password has been updated. Sign in with the new password.';
redirect('login.php');
