<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (current_user() !== null) {
    redirect(($_SESSION['user_role'] ?? '') === 'manager' ? 'manager_dashboard.php' : 'employee_dashboard.php');
}

$err = $_SESSION['signup_error'] ?? '';
unset($_SESSION['signup_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account — Burnout Care</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="page-auth">
    <div class="auth-card">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">◎</span>
            <div>
                <h1>Burnout Care</h1>
                <p class="muted">Create your account</p>
            </div>
        </div>

        <?php if ($err !== ''): ?>
            <div class="alert alert-error" role="alert"><?= h($err) ?></div>
        <?php endif; ?>

        <form method="post" action="signup_process.php" class="stack">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

            <label for="full_name">Full name</label>
            <input id="full_name" type="text" name="full_name" required maxlength="120" autocomplete="name">

            <label for="email">Work email</label>
            <input id="email" type="email" name="email" required autocomplete="email">

            <label for="department">Department <span class="muted">(optional)</span></label>
            <input id="department" type="text" name="department" maxlength="120" autocomplete="organization-title">

            <label for="role">Account type</label>
            <select id="role" name="role" required>
                <option value="">Choose…</option>
                <option value="employee">Employee</option>
                <option value="manager">Manager / HR</option>
            </select>

            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                   minlength="8" aria-describedby="pw-hint">
            <small id="pw-hint" class="muted">At least 8 characters.</small>

            <label for="password_confirm">Confirm password</label>
            <input id="password_confirm" type="password" name="password_confirm" required autocomplete="new-password">

            <button type="submit" class="btn btn-primary">Create account</button>
        </form>

        <p class="fine-print">
            Already have an account? <a href="login.php">Sign in</a>
        </p>
    </div>
</body>
</html>
