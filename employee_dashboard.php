<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$me = require_role('employee');

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$stmt = mysqli_prepare(
    $conn,
    'SELECT working_hours, workload_level, stress_level, rest_hours, burnout_risk, score, recommendation, created_at
     FROM assessments WHERE user_id = ? ORDER BY created_at DESC LIMIT 12'
);
$rows = [];
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $me['id']);
    mysqli_stmt_execute($stmt);
    $q = mysqli_stmt_get_result($stmt);
    while ($q && ($r = mysqli_fetch_assoc($q))) {
        $rows[] = $r;
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My wellbeing — Burnout Care</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="logo" href="employee_dashboard.php">Burnout Care</a>
            <nav class="nav">
                <span class="muted"><?= h($me['full_name']) ?></span>
                <a class="btn btn-ghost" href="logout.php">Sign out</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if (is_array($flash)): ?>
            <div class="alert alert-<?= h($flash['type'] ?? 'ok') ?>" role="status">
                <?= h((string) ($flash['message'] ?? '')) ?>
            </div>
        <?php endif; ?>

        <section class="grid-2">
            <div class="card">
                <h2>New self-check</h2>
                <p class="muted">Takes under a minute. Answers are saved to your profile for managers to view in aggregate.</p>
                <form method="post" action="process.php" class="stack">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

                    <label for="hours">Working hours (per day)</label>
                    <input id="hours" name="hours" type="number" step="0.5" min="0" max="16" required>

                    <label for="workload">Workload</label>
                    <select id="workload" name="workload" required>
                        <option value="Low">Low</option>
                        <option value="Medium" selected>Medium</option>
                        <option value="High">High</option>
                    </select>

                    <label for="stress">Stress</label>
                    <select id="stress" name="stress" required>
                        <option value="Low">Low</option>
                        <option value="Medium" selected>Medium</option>
                        <option value="High">High</option>
                    </select>

                    <label for="rest">Rest / sleep (hours)</label>
                    <input id="rest" name="rest" type="number" step="0.5" min="0" max="24" required>

                    <button type="submit" class="btn btn-primary">Save assessment</button>
                </form>
            </div>

            <div class="card tips">
                <h2>Recovery habits</h2>
                <ul class="list">
                    <li>Protect a non-negotiable wind-down before sleep.</li>
                    <li>Batch meetings; defend focus blocks on your calendar.</li>
                    <li>Ask for clarity on priorities when everything feels urgent.</li>
                    <li>Short walks between tasks lower perceived stress faster than “powering through.”</li>
                </ul>
            </div>
        </section>

        <section class="card mt">
            <h2>Your recent assessments</h2>
            <?php if ($rows === []): ?>
                <p class="muted">No entries yet — submit your first check-in above.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Hours</th>
                                <th>Workload</th>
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
                <p class="fine-print muted">Latest recommendation reflects the most recent submission only in the overview below.</p>
            <?php endif; ?>

            <?php if ($rows !== [] && isset($rows[0]['recommendation'])): ?>
                <div class="callout mt">
                    <strong>Latest recommendation</strong>
                    <p><?= h((string) $rows[0]['recommendation']) ?></p>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
