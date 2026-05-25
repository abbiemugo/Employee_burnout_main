<?php

declare(strict_types=1);

if (!extension_loaded('mysqli') && !extension_loaded('pdo_mysql')) {
    header('Content-Type: text/html; charset=utf-8');
    http_response_code(503);
    $serve = htmlspecialchars(__DIR__ . DIRECTORY_SEPARATOR . 'serve.bat', ENT_QUOTES, 'UTF-8');
    die(
        '<h1>Database connection failed</h1>'
        . '<p>PHP is running <strong>without</strong> MySQL support (mysqli / pdo_mysql not loaded).</p>'
        . '<p><strong>Fix:</strong> Double-click <code>' . $serve . '</code> in the project folder, '
        . 'then open <a href="http://localhost:8000/login.php">http://localhost:8000/login.php</a>.</p>'
        . '<p>Do not open PHP files from File Explorer or run <code>php -S</code> without the project <code>php.ini</code>.</p>'
    );
}

if (!function_exists('mysqli_connect')) {
    require_once __DIR__ . '/includes/mysqli_polyfill.php';
}

$servername = getenv('BURNOUT_DB_HOST') ?: 'localhost';
$username = getenv('BURNOUT_DB_USER') ?: 'root';
$password = (string) (getenv('BURNOUT_DB_PASSWORD') ?: '');
$database = getenv('BURNOUT_DB_NAME') ?: 'burnout_system';

$conn = mysqli_connect($servername, $username, $password, $database);

if (!$conn) {
    $err = mysqli_connect_error();
    $hint = '';
    if (stripos($err, 'could not find driver') !== false) {
        $hint = ' PHP needs the mysqli extension enabled. From this folder run serve.bat, or: php -c '
            . '"' . __DIR__ . DIRECTORY_SEPARATOR . 'php.ini" -S localhost:8000 -t "' . __DIR__ . '"';
    } elseif (stripos($err, 'Unknown database') !== false) {
        $hint = ' Create the database or open setup.php once (see schema.sql).';
    } elseif (stripos($err, 'Access denied') !== false) {
        $hint = ' Check MySQL username/password in db_connect.php or set BURNOUT_DB_USER / BURNOUT_DB_PASSWORD.';
    }
    die('Database connection failed: ' . $err . ($hint !== '' ? ' —' . $hint : ''));
}

mysqli_set_charset($conn, 'utf8mb4');
