<?php

declare(strict_types=1);

if (!function_exists('mysqli_connect')) {
    require_once __DIR__ . '/includes/mysqli_polyfill.php';
}

$servername = 'localhost';
$username = 'root';
$password = '';
$database = 'burnout_system';

$conn = mysqli_connect($servername, $username, $password, $database);

if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');
