<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

if (!csrf_verify($_POST['csrf'] ?? null)) {
    $_SESSION['login_error'] = 'Session expired. Please try again.';
    redirect('login.php');
}

$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$role = (string) ($_POST['role'] ?? '');

if ($email === '' || $password === '' || !in_array($role, ['employee', 'manager'], true)) {
    $_SESSION['login_error'] = 'Please fill in all fields.';
    redirect('login.php');
}

$stmt = mysqli_prepare($conn, 'SELECT id, email, password_hash, full_name, role FROM users WHERE email = ? AND role = ? LIMIT 1');
if (!$stmt) {
    $_SESSION['login_error'] = 'System error. Try again later.';
    redirect('login.php');
}

mysqli_stmt_bind_param($stmt, 'ss', $email, $role);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$user = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmt);

if (!$user || !password_verify($password, $user['password_hash'])) {
    $_SESSION['login_error'] = 'Invalid email, password, or role.';
    redirect('login.php');
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_name'] = $user['full_name'];
$_SESSION['user_role'] = $user['role'];

if ($role === 'manager') {
    redirect('manager_dashboard.php');
}
redirect('employee_dashboard.php');
