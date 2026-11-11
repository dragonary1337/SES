# Student Enrollment System

SES is a Laravel application for student records, academic setup, enrollment, payment recording, and operational reports. It uses the existing Laravel Fortify authentication starter with Blade views; new registrations are pending until an administrator activates them.

## Requirements

- PHP 8.3 or later with PDO MySQL
- Composer and Node.js/npm
- MariaDB 10.11 or MySQL 8 for database triggers, stored functions, and procedures

## Setup

1. Copy `.env.example` to `.env`, set the database connection/name/user/password, and generate an application key with `php artisan key:generate`.
2. Install dependencies with `composer install` and `npm install`.
3. Run `php artisan migrate` to create the tables, views, and MySQL/MariaDB integrity routines.
4. Optionally add demonstration academic records using `php artisan db:seed`.
5. Register an account through the application. Promote the initial administrator from the command line:

   ```powershell
   php artisan ses:make-admin admin@example.com
   ```

   The command requires confirmation and refuses to replace an already active administrator.
6. Build front-end assets using `npm run build`, then start the application with `php artisan serve`.

Do not import `Script-8.sql` directly into an existing database; it contains destructive database setup statements. The Laravel migrations are the supported schema path.

## Access and workflows

- Registration creates a pending Operator account; it cannot be used to sign in until activated by an administrator. To bootstrap the first administrator, register an account and run `php artisan ses:make-admin your-email@example.com`; after that, an active administrator can approve new users in **User accounts**. Correct credentials for a pending account show an approval message on the login page.
- Active users can manage student records, process enrollment/drop/drop-add operations, record payments, and view reports.
- Only administrators can edit departments, programs, subjects, instructors, sections, payment methods, and account roles/statuses.
- Enrollment and payment records are transactional. Drop/add only switches sections within the same school year and semester. Payments are append-only and require an active enrollment for the selected term.
- Reports support student, enrollment, section-availability, and payment datasets with term/status filters. CSV exports are spreadsheet-compatible; use the browser's **Print / Save PDF** action for PDF output.

## Validation

The project test suite uses an isolated in-memory SQLite database:

```powershell
php artisan test
vendor\bin\pint --test
```

MySQL/MariaDB-specific checks, triggers, stored functions, and stored procedures are installed only on those database drivers. Application validation and transaction rules are tested against SQLite; production deployment should also run migrations and integration checks on MariaDB/MySQL.
