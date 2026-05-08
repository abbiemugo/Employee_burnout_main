# Employee Burnout System

Employee wellbeing and burnout-risk tracking web app built with **PHP 8+** and **MySQL/MariaDB**.

**Author / Project credit:** **Abigael mugo**

## Features

- **Employee portal:** quick self check-in (hours, workload, stress, rest) + assessment history
- **Manager/HR portal:** team overview, risk summary, filter by risk (Low/Medium/High)
- **Secure auth:** bcrypt password hashing, sessions, CSRF protection, prepared statements

## Requirements

- PHP 8+ (with `mysqli` enabled)
- MySQL or MariaDB running locally

## Run locally (Windows)

1. Start MySQL/MariaDB.
2. Create DB & tables by importing `Employee_burnout_system-main/schema.sql` (recommended).
3. Seed demo accounts (one time):
   - `http://localhost:8080/setup.php`  
   - Re-seed/reset demo data: `http://localhost:8080/setup.php?force=1`
4. Start the PHP server:

```powershell
cd "C:\Users\KIMISH\Documents\Employee_burnout_system-main\Employee_burnout_system-main"
php -S localhost:8080 -t .
```

Open:
- `http://localhost:8080/login.php`

## Demo credentials

Password for both: **`password123`**

- **Employee:** `employee@demo.com` (Role: Employee) — Name: **Abigael mugo**
- **Manager/HR:** `manager@demo.com` (Role: Manager / HR) — Name: **peter salasya**

## Notes

- `setup.php` can reset data with `?force=1` — remove or protect it before deploying publicly.

