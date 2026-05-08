<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$me = require_role('manager');

$filter = (string) ($_GET['risk'] ?? '');
$role = 'employee';
$rows = [];

$base = 'SELECT a.id, a.created_at, a.working_hours, a.workload_level, a.stress_level, a.rest_hours,
               a.burnout_risk, a.score, a.recommendation, u.full_name, u.email, u.department
        FROM assessments a
        JOIN users u ON u.id = a.user_id
        WHERE u.role = ? ';

if (in_array($filter, ['Low', 'Medium', 'High'], true)) {
    $sql = $base . ' AND a.burnout_risk = ? ORDER BY a.created_at DESC LIMIT 200';
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ss', $role, $filter);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($result && ($r = mysqli_fetch_assoc($result))) {
            $rows[] = $r;
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $sql = $base . ' ORDER BY a.created_at DESC LIMIT 200';
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $role);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($result && ($r = mysqli_fetch_assoc($result))) {
            $rows[] = $r;
        }
        mysqli_stmt_close($stmt);
    }
}

$summary = ['Low' => 0, 'Medium' => 0, 'High' => 0];
$sumRes = mysqli_query(
    $conn,
    "SELECT burnout_risk, COUNT(*) c FROM assessments a JOIN users u ON u.id=a.user_id WHERE u.role='employee' GROUP BY burnout_risk"
);
if ($sumRes) {
    while ($s = mysqli_fetch_assoc($sumRes)) {
        $summary[$s['burnout_risk']] = (int) $s['c'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Team overview — Burnout Care</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="logo" href="manager_dashboard.php">Burnout Care</a>
            <nav class="nav">
                <span class="muted"><?= h($me['full_name']) ?> · Manager</span>
                <a class="btn btn-ghost" href="logout.php">Sign out</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="summary-row">
            <div class="stat">
                <span class="stat-label">Low risk</span>
                <span class="stat-value"><?= (int) $summary['Low'] ?></span>
            </div>
            <div class="stat">
                <span class="stat-label">Medium</span>
                <span class="stat-value"><?= (int) $summary['Medium'] ?></span>
            </div>
            <div class="stat">
                <span class="stat-label">High</span>
                <span class="stat-value stat-warn"><?= (int) $summary['High'] ?></span>
            </div>
        </div>

        <section class="card">
            <div class="row-between">
                <h2>Employee assessments</h2>
                <form method="get" class="inline">
                    <label class="sr-only" for="risk">Filter by risk</label>
                    <select id="risk" name="risk" onchange="this.form.submit()">
                        <option value="">All risks</option>
                        <option value="Low" <?= $filter === 'Low' ? 'selected' : '' ?>>Low</option>
                        <option value="Medium" <?= $filter === 'Medium' ? 'selected' : '' ?>>Medium</option>
                        <option value="High" <?= $filter === 'High' ? 'selected' : '' ?>>High</option>
                    </select>
                </form>
            </div>
            <p class="muted">Latest 200 submissions from employees. Use filters to prioritize follow-ups.</p>

            <?php if ($rows === []): ?>
                <p class="muted">No assessments yet. Ask your team to complete a check-in from their dashboard.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Name</th>
                                <th>Dept</th>
                                <th>Hours</th>
                                <th>Load</th>
                                <th>Stress</th>
                                <th>Rest</th>
                                <th>Score</th>
                                <th>Risk</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td><?= h(date('Y-m-d H:i', strtotime((string) $r['created_at']))) ?></td>
                                    <td><?= h((string) $r['full_name']) ?></td>
                                    <td><?= h((string) ($r['department'] ?? '')) ?></td>
                                    <td><?= h((string) $r['working_hours']) ?></td>
                                    <td><?= h((string) $r['workload_level']) ?></td>
                                    <td><?= h((string) $r['stress_level']) ?></td>
                                    <td><?= h((string) $r['rest_hours']) ?></td>
                                    <td><?= h((string) $r['score']) ?></td>
                                    <td><span class="pill risk-<?= h(strtolower((string) $r['burnout_risk'])) ?>"><?= h((string) $r['burnout_risk']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($rows !== []): ?>
            <section class="card mt">
                <h2>Latest narrative notes</h2>
                <div class="notes">
                    <?php foreach (array_slice($rows, 0, 8) as $r): ?>
                        <article class="note">
                            <header>
                                <strong><?= h((string) $r['full_name']) ?></strong>
                                <span class="muted"><?= h(date('M j', strtotime((string) $r['created_at']))) ?></span>
                                <span class="pill risk-<?= h(strtolower((string) $r['burnout_risk'])) ?>"><?= h((string) $r['burnout_risk']) ?></span>
                            </header>
                            <p><?= h((string) ($r['recommendation'] ?? '')) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
