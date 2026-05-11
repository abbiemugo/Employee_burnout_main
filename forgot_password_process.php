<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/password_reset.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('forgot_password.php');
}

if (!csrf_verify($_POST['csrf'] ?? null)) {
    $_SESSION['forgot_password_error'] = 'Session expired. Please try again.';
    redirect('forgot_password.php');
}

$email = strtolower(trim((string) ($_POST['email'] ?? '')));

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['forgot_password_error'] = 'Please enter a valid email address.';
    redirect('forgot_password.php');
}

password_reset_issue_for_email($conn, $email);

redirect('forgot_password.php?requested=1');
