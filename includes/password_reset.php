<?php

declare(strict_types=1);

/**
 * Password reset helpers. Schema is ensured on demand.
 */

require_once __DIR__ . '/mail.php';

function password_reset_ensure_schema(mixed $conn): void
{
    static $done = false;
    if ($done) {
        return;
    }

    $sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS password_resets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_password_resets_token_hash (token_hash),
  KEY idx_password_resets_user (user_id),
  KEY idx_password_resets_expires (expires_at),
  CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;
SQL;

    if (!mysqli_query($conn, $sql)) {
        throw new RuntimeException('Could not initialize password resets: ' . mysqli_error($conn));
    }

    $done = true;
}

/**
 * Builds an absolute URL to a sibling script based on SCRIPT_NAME's directory (works for root installs and subfolders).
 */
function password_reset_absolute_url(string $scriptFile): string
{
    $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $sn = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = dirname($sn);

    $scriptFile = trim($scriptFile, '/');

    if ($dir === '/' || $dir === '.' || $dir === '') {
        $path = '/' . $scriptFile;
    } else {
        $dir = trim($dir, '/');
        $path = '/' . ($dir !== '' ? $dir . '/' : '') . $scriptFile;
        $path = preg_replace('#/+#', '/', $path) ?? $path;
    }

    return $scheme . '://' . $host . $path;
}

/**
 * @param mixed $conn DB connection from db_connect.php
 * @return array{user_found:bool, mail_attempted:bool, mail_ok:bool}
 */
function password_reset_issue_for_email(mixed $conn, string $email): array
{
    password_reset_ensure_schema($conn);

    $out = ['user_found' => false, 'mail_attempted' => false, 'mail_ok' => false];

    $q = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1');
    if (!$q) {
        return $out;
    }
    mysqli_stmt_bind_param($q, 's', $email);
    mysqli_stmt_execute($q);
    $res = mysqli_stmt_get_result($q);
    $user = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($q);

    if (!$user) {
        return $out;
    }

    $out['user_found'] = true;

    $userId = (int) $user['id'];

    $rawToken = bin2hex(random_bytes(32));
    $hash = hash('sha256', $rawToken);

    $del = mysqli_prepare($conn, 'DELETE FROM password_resets WHERE user_id = ?');
    if ($del) {
        mysqli_stmt_bind_param($del, 'i', $userId);
        mysqli_stmt_execute($del);
        mysqli_stmt_close($del);
    }

    $ins = mysqli_prepare(
        $conn,
        'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
    );
    if (!$ins) {
        return $out;
    }
    mysqli_stmt_bind_param($ins, 'is', $userId, $hash);
    if (!mysqli_stmt_execute($ins)) {
        mysqli_stmt_close($ins);
        return $out;
    }
    mysqli_stmt_close($ins);

    $link = password_reset_absolute_url('reset_password.php') . '?token=' . rawurlencode($rawToken);

    $subject = 'Reset your Burnout Care password';
    $body = "You asked to reset your password.\r\n\r\nOpen this link within one hour:\r\n{$link}\r\n\r\nIf you didn't request this, you can ignore this message.\r\n";

    $out['mail_attempted'] = true;
    $out['mail_ok'] = app_send_mail($email, $subject, $body);
    if (!$out['mail_ok']) {
        $_SESSION['password_reset_link_flash'] = $link;
    }

    return $out;
}

/** @param mixed $conn */
function password_reset_find_valid_user_id(mixed $conn, string $rawToken): ?int
{
    password_reset_ensure_schema($conn);

    if ($rawToken === '' || strlen($rawToken) !== 64 || !preg_match('/^[a-fA-F0-9]{64}$/', $rawToken)) {
        return null;
    }

    $hash = hash('sha256', $rawToken);

    $stmt = mysqli_prepare(
        $conn,
        'SELECT user_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW() LIMIT 1'
    );
    if (!$stmt) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, 's', $hash);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    if (!$row) {
        return null;
    }

    return (int) $row['user_id'];
}

/** @param mixed $conn DB connection */
function password_reset_apply_new_password(mixed $conn, string $newPasswordHash, string $rawToken): bool
{
    password_reset_ensure_schema($conn);

    if ($rawToken === '' || strlen($rawToken) !== 64 || !preg_match('/^[a-fA-F0-9]{64}$/', $rawToken)) {
        return false;
    }

    $hash = hash('sha256', $rawToken);

    $stmt = mysqli_prepare(
        $conn,
        'SELECT user_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW() LIMIT 1'
    );
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 's', $hash);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    if (!$row) {
        return false;
    }

    $userId = (int) $row['user_id'];

    $upd = mysqli_prepare($conn, 'UPDATE users SET password_hash = ? WHERE id = ?');
    if (!$upd) {
        return false;
    }
    mysqli_stmt_bind_param($upd, 'si', $newPasswordHash, $userId);
    if (!mysqli_stmt_execute($upd)) {
        mysqli_stmt_close($upd);
        return false;
    }
    mysqli_stmt_close($upd);

    $delRows = mysqli_prepare($conn, 'DELETE FROM password_resets WHERE user_id = ?');
    if ($delRows) {
        mysqli_stmt_bind_param($delRows, 'i', $userId);
        mysqli_stmt_execute($delRows);
        mysqli_stmt_close($delRows);
    }

    return true;
}
