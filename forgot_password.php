<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (current_user() !== null) {
    redirect(($_SESSION['user_role'] ?? '') === 'manager' ? 'manager_dashboard.php' : 'employee_dashboard.php');
}

$requested = isset($_GET['requested']);

$err = $_SESSION['forgot_password_error'] ?? '';
unset($_SESSION['forgot_password_error']);

$flashLink = '';
if ($requested) {
    $flashLink = (string) ($_SESSION['password_reset_link_flash'] ?? '');
    if ($flashLink !== '') {
        unset($_SESSION['password_reset_link_flash']);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset password — Burnout Care</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="page-auth">
    <div class="auth-card">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">◎</span>
            <div>
                <h1>Burnout Care</h1>
                <p class="muted">Forgot your password?</p>
            </div>
        </div>

        <?php if ($err !== ''): ?>
            <div class="alert alert-error" role="alert"><?= h($err) ?></div>
        <?php endif; ?>

        <?php if ($requested): ?>
            <?php if ($flashLink !== ''): ?>
                <div class="alert alert-ok" role="status">
                    Your reset link is ready. On many PCs, outgoing mail from PHP isn’t configured, so use this
                    instead (valid for about one hour):
                </div>
                <div class="note">
                    <p><a href="<?= h($flashLink) ?>"><?= h($flashLink) ?></a></p>
                </div>
            <?php else: ?>
                <p class="muted">If your email matches an account, check your inbox for a reset message.</p>
            <?php endif; ?>
        <?php endif; ?>

        <form method="post" action="forgot_password_process.php" class="stack">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <label for="email">Work email</label>
            <input id="email" type="email" name="email" required autocomplete="email"
                   placeholder="same email you sign in with">

            <button type="submit" class="btn btn-primary">Send recovery link</button>
        </form>

        <p class="fine-print">
            <a href="login.php">Back to sign in</a>
        </p>
    </div>
</body>
</html>
