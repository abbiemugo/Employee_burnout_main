<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/password_reset.php';

$token = preg_replace('/[^a-fA-F0-9]/', '', (string) ($_GET['token'] ?? ''));

if (strlen($token) !== 64) {
    $token = '';
}

$err = $_SESSION['reset_password_error'] ?? '';
unset($_SESSION['reset_password_error']);

$validToken = ($token !== '' && password_reset_find_valid_user_id($conn, $token) !== null);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New password — Burnout Care</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="page-auth">
    <div class="auth-card">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">◎</span>
            <div>
                <h1>Burnout Care</h1>
                <p class="muted"><?= $validToken ? 'Choose a new password' : 'Password reset' ?></p>
            </div>
        </div>

        <?php if ($err !== ''): ?>
            <div class="alert alert-error" role="alert"><?= h($err) ?></div>
        <?php endif; ?>

        <?php if (!$validToken): ?>
            <p class="muted">
                This reset link is missing, invalid, or has expired.
                Request a new one from the sign-in page.
            </p>
            <p class="fine-print">
                <a href="login.php">Back to sign in</a>
            </p>
        <?php else: ?>

            <form method="post" action="reset_password_process.php" class="stack">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="token" value="<?= h($token) ?>">

                <label for="password">New password</label>
                <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">
                <small class="muted">At least 8 characters.</small>

                <label for="password_confirm">Confirm new password</label>
                <input id="password_confirm" type="password" name="password_confirm" required autocomplete="new-password">

                <button type="submit" class="btn btn-primary">Save password</button>
            </form>

            <p class="fine-print">
                <a href="login.php">Cancel — back to sign in</a>
            </p>

        <?php endif; ?>

    </div>
</body>
</html>
