<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/burnout.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('employee_dashboard.php');
}

$me = require_role('employee');

if (!csrf_verify($_POST['csrf'] ?? null)) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Session expired. Please try again.'];
    redirect('employee_dashboard.php');
}

$hours = (float) ($_POST['hours'] ?? 0);
$workload = (string) ($_POST['workload'] ?? '');
$stress = (string) ($_POST['stress'] ?? '');
$rest = (float) ($_POST['rest'] ?? 0);

$valid = ['Low', 'Medium', 'High'];
if (!in_array($workload, $valid, true) || !in_array($stress, $valid, true)) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid workload or stress value.'];
    redirect('employee_dashboard.php');
}

$out = compute_burnout_assessment($hours, $workload, $stress, $rest);

$stmt = mysqli_prepare(
    $conn,
    'INSERT INTO assessments (user_id, working_hours, workload_level, stress_level, rest_hours, burnout_risk, score, recommendation)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
if (!$stmt) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Could not save assessment.'];
    redirect('employee_dashboard.php');
}

$uid = $me['id'];
$risk = $out['risk'];
$score = $out['score'];
$rec = $out['recommendation'];

mysqli_stmt_bind_param(
    $stmt,
    'idssdsis',
    $uid,
    $hours,
    $workload,
    $stress,
    $rest,
    $risk,
    $score,
    $rec
);

$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if (!$ok) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Could not save assessment.'];
    redirect('employee_dashboard.php');
}

$_SESSION['flash'] = [
    'type' => 'ok',
    'message' => 'Assessment saved. Risk level: ' . $out['risk'] . ' (score ' . $out['score'] . '/100).',
];
redirect('employee_dashboard.php');
