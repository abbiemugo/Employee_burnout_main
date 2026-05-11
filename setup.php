<?php

declare(strict_types=1);

/**
 * One-time setup: creates tables (if missing) and demo users.
 * Remove or protect this file in production.
 */

$lockFile = __DIR__ . '/setup.lock';
$force = isset($_GET['force']) && $_GET['force'] === '1';

if (file_exists($lockFile) && !$force) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<p>Setup already completed. Delete <code>setup.lock</code> or visit with <code>?force=1</code> to re-seed.</p>';
    echo '<p><a href="login.php">Go to login</a></p>';
    exit;
}

require_once __DIR__ . '/db_connect.php';

$ddl = <<<SQL
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(255) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  role ENUM('employee', 'manager') NOT NULL DEFAULT 'employee',
  department VARCHAR(120) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS assessments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  working_hours DECIMAL(4,1) NOT NULL,
  workload_level ENUM('Low', 'Medium', 'High') NOT NULL,
  stress_level ENUM('Low', 'Medium', 'High') NOT NULL,
  rest_hours DECIMAL(4,1) NOT NULL,
  burnout_risk ENUM('Low', 'Medium', 'High') NOT NULL,
  score TINYINT UNSIGNED NOT NULL,
  recommendation TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_assessments_user (user_id),
  KEY idx_assessments_created (created_at),
  KEY idx_assessments_risk (burnout_risk),
  CONSTRAINT fk_assessments_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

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

try {
    foreach (explode(';', $ddl) as $stmt) {
        $stmt = trim($stmt);
        if ($stmt === '') {
            continue;
        }
        if (!mysqli_query($conn, $stmt)) {
            throw new RuntimeException(mysqli_error($conn));
        }
    }

    $countRes = mysqli_query($conn, 'SELECT COUNT(*) AS c FROM users');
    if (!$countRes) {
        throw new RuntimeException(mysqli_error($conn));
    }
    $row = mysqli_fetch_assoc($countRes);
    $cnt = (int) ($row['c'] ?? 0);

    if ($cnt === 0 || $force) {
        if ($force) {
            mysqli_query($conn, 'DELETE FROM assessments');
            mysqli_query($conn, 'DELETE FROM users');
        }

        $empHash = password_hash('password123', PASSWORD_DEFAULT);
        $mgrHash = password_hash('password123', PASSWORD_DEFAULT);

        $sqlIns = 'INSERT INTO users (email, password_hash, full_name, role, department) VALUES (?, ?, ?, ?, ?)';

        $ins1 = $conn->prepare($sqlIns);
        if (!$ins1) {
            throw new RuntimeException(mysqli_error($conn));
        }
        $email1 = 'employee@demo.com';
        $name1 = 'Abigael Mugo';
        $role1 = 'employee';
        $dept1 = 'Operations';
        $ins1->bind_param('sssss', $email1, $empHash, $name1, $role1, $dept1);
        $ins1->execute();
        $ins1->close();

        $ins2 = $conn->prepare($sqlIns);
        if (!$ins2) {
            throw new RuntimeException(mysqli_error($conn));
        }
        $email2 = 'manager@demo.com';
        $name2 = 'David Muchiri';
        $role2 = 'manager';
        $dept2 = 'HR';
        $ins2->bind_param('sssss', $email2, $mgrHash, $name2, $role2, $dept2);
        $ins2->execute();
        $ins2->close();

        $empIdRow = mysqli_query($conn, "SELECT id FROM users WHERE email='employee@demo.com' LIMIT 1");
        $empId = 0;
        if ($empIdRow && ($er = mysqli_fetch_assoc($empIdRow))) {
            $empId = (int) $er['id'];
        }
        if ($empId > 0) {
            require_once __DIR__ . '/includes/burnout.php';
            $demo = compute_burnout_assessment(9.0, 'High', 'Medium', 5.5);
            $a = $conn->prepare(
                'INSERT INTO assessments (user_id, working_hours, workload_level, stress_level, rest_hours, burnout_risk, score, recommendation)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            if ($a) {
                $wh = 9.0;
                $wl = 'High';
                $st = 'Medium';
                $rh = 5.5;
                $br = $demo['risk'];
                $sc = $demo['score'];
                $rc = $demo['recommendation'];
                $a->bind_param('idssdsis', $empId, $wh, $wl, $st, $rh, $br, $sc, $rc);
                $a->execute();
                $a->close();
            }
        }
    }

    file_put_contents($lockFile, date('c'));
} catch (Throwable $e) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<p>Setup failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    exit;
}

header('Content-Type: text/html; charset=utf-8');
echo '<p>Setup finished. Demo logins (password: <strong>password123</strong>):</p>';
echo '<ul><li>employee@demo.com — Employee</li><li>manager@demo.com — Manager / HR</li></ul>';
echo '<p><a href="login.php">Go to login</a></p>';
