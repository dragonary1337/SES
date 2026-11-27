# Student Enrollment System

SES is a Laravel application for student records, academic setup, enrollment, payment recording, and operational reports. It uses Blade views and has no login or registration screen: an account switcher in the sidebar chooses which SES account the browser session uses.

## Requirements

- PHP 8.3 or later with PDO MySQL (MariaDB/MySQL) or PDO SQLite (local development and tests)
- Composer and Node.js/npm
- MariaDB 10.11 or MySQL 8, or SQLite for local development and tests

## Setup

1. Copy `.env.example` to `.env`, set the database connection/name/user/password, and generate an application key with `php artisan key:generate`.
2. Install dependencies with `composer install` and `npm install`.
3. Run `php artisan migrate` to create the relational schema and reporting views.
4. Run `php artisan db:seed` to add the default accounts (`admin` - Admin, `staff` - Staff, `viewer` - User) and demonstration academic records.
5. If every administrator account is lost, recreate one from the command line:

   ```powershell
   php artisan ses:make-admin admin@example.com
   ```

   The command requires confirmation and refuses to run while an active administrator exists.
6. Build front-end assets using `npm run build`, then start the application with `php artisan serve`.

The standalone `student_enrollment_system.sql` script is for a new, empty database and includes the core schema, sample records, and reporting views. For application setup, use the Laravel migrations.

## Access and workflows

- There is no login or registration. The first visit uses the first active **User** account (then Staff, then Admin); the account switcher at the top of the sidebar changes the account for the session.
- **User** accounts can only view school data: dashboard, students, academic setup, enrollments, payments, and reports (including CSV export). Write pages return HTTP 403.
- **Staff** accounts can also create, edit, and delete students and academic setup records, enroll and drop students, and record payments.
- **Admin** accounts can do everything Staff can, and also manage accounts in **User accounts** (add Admin/Staff/User accounts, change role/status, delete). The system keeps at least one active administrator, and an admin cannot delete the account they are currently using.
- The switcher is intended for classroom demonstration: anyone who can open the site can choose an Admin account.
- Enrollment checks student status and section capacity. Payments are append-only and require an active enrollment for the selected term.
- Enrollment capacity checks are not serialized across simultaneous requests; this milestone build is intended for demonstration rather than concurrent production enrollment.
- Reports support student, enrollment, section-availability, and payment datasets with term/status filters. CSV exports are spreadsheet-compatible; use the browser's **Print / Save PDF** action for PDF output.

## Validation

The project test suite uses an isolated in-memory SQLite database:

```powershell
php artisan test
vendor\bin\pint --test
```

Enrollment and payment validation is covered by feature tests using SQLite. The standalone SQL script includes the core schema, sample records, and reporting views; Laravel migrations remain the supported schema path. After pulling this change into an existing database, run `php artisan migrate:fresh --seed` (this deletes existing data) because the users `role`/`status` values changed.
