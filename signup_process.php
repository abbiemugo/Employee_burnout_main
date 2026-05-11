<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('signup.php');
}

if (!csrf_verify($_POST['csrf'] ?? null)) {
    $_SESSION['signup_error'] = 'Session expired. Please try again.';
    redirect('signup.php');
}

$fullName = trim((string) ($_POST['full_name'] ?? ''));
$emailRaw = trim((string) ($_POST['email'] ?? ''));
$email = strtolower($emailRaw);
$password = (string) ($_POST['password'] ?? '');
$confirm = (string) ($_POST['password_confirm'] ?? '');
$role = (string) ($_POST['role'] ?? '');
$department = trim((string) ($_POST['department'] ?? ''));

if (
    $fullName === ''
    || $email === ''
    || $password === ''
    || !in_array($role, ['employee', 'manager'], true)
) {
    $_SESSION['signup_error'] = 'Please fill in all required fields.';
    redirect('signup.php');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['signup_error'] = 'Please enter a valid email address.';
    redirect('signup.php');
}

if (strlen($password) < 8) {
    $_SESSION['signup_error'] = 'Password must be at least 8 characters.';
    redirect('signup.php');
}

if (!hash_equals($password, $confirm)) {
    $_SESSION['signup_error'] = 'Passwords do not match.';
    redirect('signup.php');
}

$dup = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1');
if (!$dup) {
    $_SESSION['signup_error'] = 'Unable to verify email. Try again later.';
    redirect('signup.php');
}

mysqli_stmt_bind_param($dup, 's', $email);
mysqli_stmt_execute($dup);
$res = mysqli_stmt_get_result($dup);
$existing = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($dup);

if ($existing) {
    $_SESSION['signup_error'] = 'An account with this email already exists.';
    redirect('signup.php');
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$dept = $department !== '' ? $department : null;

$ins = mysqli_prepare(
    $conn,
    'INSERT INTO users (email, password_hash, full_name, role, department) VALUES (?, ?, ?, ?, ?)'
);
if (!$ins) {
    $_SESSION['signup_error'] = 'Could not create account. Try again later.';
    redirect('signup.php');
}

mysqli_stmt_bind_param($ins, 'sssss', $email, $hash, $fullName, $role, $dept);
$ok = mysqli_stmt_execute($ins);
mysqli_stmt_close($ins);

if (!$ok) {
    $_SESSION['signup_error'] = 'Could not create account. Try again later.';
    redirect('signup.php');
}

$_SESSION['login_notice'] = 'Your account was created. You can sign in now.';
redirect('login.php');
