<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if ($user === null) {
    redirect('login.php');
}

if ($user['role'] === 'manager') {
    redirect('manager_dashboard.php');
}
redirect('employee_dashboard.php');
