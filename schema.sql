-- Employee Burnout System — import in MySQL/MariaDB (phpMyAdmin or CLI)
-- Then open setup.php once in the browser to seed demo accounts (hashed passwords).

CREATE DATABASE IF NOT EXISTS burnout_system
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE burnout_system;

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
  score TINYINT UNSIGNED NOT NULL COMMENT 'Computed 0–100 risk score',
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
