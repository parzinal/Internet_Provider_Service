# Secure Vanilla PHP Subscriber Billing System

This project is a security-first vanilla PHP implementation for subscriber management, billing, collections, and disconnection/reactivation workflows.

## Stack

- PHP 8.2+
- MySQL or MariaDB
- Composer (autoload only)

## Security Baseline

- Role-based access control for Admin, Supervisor, and Front Desk
- Argon2id password hashing
- Account lockout on repeated failed logins
- CSRF protection for mutating requests
- Centralized output escaping and request validation
- Immutable audit logs for critical actions
- Application-layer encryption for sensitive subscriber PII fields

## Quick Start (Laragon)

1. Copy `.env.example` to `.env` and fill database values.
2. Create DB: `C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS internet_cable_provider CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"`.
3. Run Composer with absolute PHP path: `C:\laragon\bin\php\php-8.3.28-Win32-vs16-x64\php.exe C:\laragon\bin\composer\composer.phar install`.
4. Run `C:\laragon\bin\php\php-8.3.28-Win32-vs16-x64\php.exe scripts/generate_key.php`.
5. Run `C:\laragon\bin\php\php-8.3.28-Win32-vs16-x64\php.exe scripts/migrate.php`.
6. Run `C:\laragon\bin\php\php-8.3.28-Win32-vs16-x64\php.exe scripts/seed.php`.
7. Point Laragon virtual host root to the `public` folder.

## Database Backups

- Manual backup/download: go to **Settings > Backup**, click **Create Static Backup**, then click **Download** for any listed file.
- Backup list management: delete any stored backup from the same page; list view is paginated at 25 files per page.
- Downloaded file name is `internet_cable_provider.sql` (database-name style), similar to phpMyAdmin exports.
- Automatic month-end backup: run `C:\laragon\bin\php\php-8.3.28-Win32-vs16-x64\php.exe scripts/generate_month_end_backup.php` from a scheduler (Windows Task Scheduler recommended).
- The month-end script creates one backup per month (`internet_cable_provider_month_end_YYYYMM.sql`) on the last day of the month and skips duplicates.
- Optional force run for testing: `C:\laragon\bin\php\php-8.3.28-Win32-vs16-x64\php.exe scripts/generate_month_end_backup.php --force`.
- Database target is `internet_cable_provider`.

## Seeder Scenarios

- `database/seeders/003_subscriber_payment_status_scenarios.sql` seeds subscriber test cases aligned with billing/payment behavior.
- `SEED-PAID-001`: active, all recent seeded bills are paid.
- `SEED-DELAY-001`: active, exactly 1 unpaid month (delayed by one month).
- `SEED-REACT-001`: `for_reactivation`, exactly 2 unpaid months (reactivation-ready sample).
- `SEED-TERM-001`: terminated, settled historical paid bills.

## Initial Credentials

- Email: admin@local.test
- Password: ChangeMe123!

Change the password immediately after first login.
