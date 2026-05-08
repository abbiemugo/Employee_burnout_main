<?php

declare(strict_types=1);

require_once __DIR__ . '/db_connect.php';

header('Content-Type: text/plain; charset=utf-8');
echo "Connected to database OK.\n";
echo 'Server info: ' . mysqli_get_server_info($conn) . "\n";
