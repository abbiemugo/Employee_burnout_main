<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (current_user() !== null) {
    redirect(($_SESSION['user_role'] ?? '') === 'manager' ? 'manager_dashboard.php' : 'employee_dashboard.php');
}

$err = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — Burnout Care</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="page-auth">
    <div class="auth-card">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">◎</span>
            <div>
                <h1>Burnout Care</h1>
                <p class="muted">Employee wellbeing &amp; risk tracking</p>
            </div>
        </div>

        <?php
        $notice = $_SESSION['login_notice'] ?? '';
        unset($_SESSION['login_notice']);
        ?>

        <?php if ($notice !== ''): ?>
            <div class="alert alert-ok" role="status"><?= h($notice) ?></div>
        <?php endif; ?>

        <?php if ($err !== ''): ?>
            <div class="alert alert-error" role="alert"><?= h($err) ?></div>
        <?php endif; ?>

        <form method="post" action="login_process.php" class="stack">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

            <label for="email">Work email</label>
            <input id="email" type="email" name="email" required autocomplete="username">

            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password">

            <label for="role">Sign in as</label>
            <select id="role" name="role" required>
                <option value="">Choose role…</option>
                <option value="employee">Employee</option>
                <option value="manager">Manager / HR</option>
            </select>

            <button type="submit" class="btn btn-primary">Sign in</button>
        </form>

        <p class="fine-print">
            Forgot your password? <a href="forgot_password.php">Reset it</a>
        </p>

        <p class="fine-print">
            New here? <a href="signup.php">Create an account</a>
        </p>
    </div>
</body>
</html>
