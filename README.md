# MediCore — Laravel Clinic Management System

MediCore is a Laravel and MySQL clinic management system for administrators, doctors, receptionists, and pharmacists. It supports patient records, appointment scheduling, consultations and prescriptions, pharmacy inventory, billing, and role-based staff workflows. The application uses server-rendered Blade pages, Laravel session authentication, Sanctum API tokens, and transactional services for clinical and billing workflows. See the [search and GitHub setup notes](docs/SEO.md).

## Features

- Role-based access enforced in Laravel middleware and policies.
- Patient registration, search, profile history, allergies, chronic conditions, secure medical-document uploads, appointments, consultations, prescriptions, and billing history.
- Doctor profiles and photos, specializations, experience, working schedules with breaks, consultation fees, and active status.
- Appointment booking with server-checked doctor schedules, overlap prevention, rescheduling, cancellation, and calendar views.
- Doctor-owned consultation records and prescriptions linked to consultations.
- Batch-level pharmacy inventory with expiry dates, first-expiry-first-out dispensing, adjustments, and stock movement history.
- Server-calculated invoices, additional clinic services, configured tax and payment methods, partial payments, refunds, and printable PDF invoices, receipts, and prescriptions.
- Role-specific dashboards, date-filtered operational and finance reports, appointment/payment CSV export, follow-up and medicine-expiry alerts, login history, and audit records.
- Responsive Bootstrap interface, FullCalendar, and Chart.js. These load from public CDNs; the app does not require a JavaScript build step.

## Stack

- PHP 8.3+, Laravel 13, Composer
- MySQL 8 (primary database), PDO MySQL
- Blade, HTML, CSS, JavaScript, Bootstrap 5
- Sanctum, DomPDF, Chart.js, FullCalendar
- Adminer for local database inspection

## Requirements

Install PHP 8.3 or later with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `intl`, `dom`, `xml`, `ctype`, `tokenizer`, and `bcmath`; Composer 2; and MySQL 8. Node.js is optional because frontend assets are served directly from `public/`.

## Local installation

1. Create a MySQL database using the SQL below or Adminer:

   ```sql
   CREATE DATABASE medicore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Install PHP dependencies and prepare the environment:

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

   On Windows PowerShell, use `Copy-Item .env.example .env` instead of `cp`.

3. Set the MySQL connection values in `.env`:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=medicore
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. Create the database schema and link public storage:

   ```bash
   php artisan migrate
   php artisan storage:link
   ```

5. To create the four local demo login users without adding sample patient or clinic records, run:

   ```bash
   php artisan db:seed --class=DemoAccountsSeeder
   ```

   This seeder is restricted to `local` and `testing`. It creates or resets only the Super Admin, Doctor, Receptionist, and Pharmacist demo accounts. Credentials are listed in [Authentication and staff setup](docs/AUTHENTICATION.md). The general `DatabaseSeeder` includes fictional development clinic records; you do not need to run it for the demo logins.

6. Start the local server and open `http://127.0.0.1:8000`:

   ```bash
   php artisan serve
   ```

To enable public self-registration locally, set `MEDICORE_PUBLIC_REGISTRATION=true` in `.env`.

Local/testing demo accounts are real database users with these credentials:

| Role | Email |
| --- | --- |
| Super Admin | `admin@medicore.test` |
| Doctor | `doctor@medicore.test` |
| Receptionist | `reception@medicore.test` |
| Pharmacist | `pharmacy@medicore.test` |

Use these accounts only in a local or testing environment. Re-running the demo seeder resets their passwords. Do not use demo credentials in production.

## Adminer

Run Adminer from your local PHP/MySQL development stack and sign in with:

- System: MySQL
- Server: `127.0.0.1` (or the MySQL service name in Docker)
- Username/password: the values in `.env`
- Database: `medicore`

Use Adminer to inspect and export records. Keep schema changes in Laravel migrations; do not use Adminer to alter application tables. Application queries go through Laravel's Eloquent/query builder.

## Tests

The feature suite uses an in-memory SQLite database and exercises real Eloquent persistence:

```bash
composer test
# or
php artisan test
```

The tests cover the full web authentication lifecycle, invitations, role/permission checks, API token login, patient authorization, appointment conflicts and schedule boundaries, consultation ownership, prescriptions, invoice totals and payment limits, refunds, and pharmacy stock movements. For deployment-specific confidence, also run migrations and the suite against a disposable MySQL 8 database.

See [Authentication and staff setup](docs/AUTHENTICATION.md) for email delivery, account approval, permissions, and the production Super Admin setup command.

## API

API routes are documented in [docs/API.md](docs/API.md). Obtain a Sanctum token with `POST /api/auth/login`, then send `Authorization: Bearer <token>` and `Accept: application/json`. Validation errors use Laravel's JSON `422` response format; successful responses use a `data` envelope, and paginated resources include `meta` and `links`.

## GitHub topics

Add these 20 topics to the repository's About section on GitHub to make the project easier to discover:

`clinic-management`, `clinic-management-system`, `clinic-software`, `healthcare`, `healthcare-management`, `medical-software`, `laravel`, `php`, `mysql`, `bootstrap`, `patient-management`, `patient-records`, `appointment-scheduling`, `appointment-management`, `prescription-management`, `pharmacy-inventory`, `pharmacy-management`, `inventory-management`, `medical-billing`, `role-based-access-control`

## Data model

The schema and relationships are documented in [docs/DATABASE.md](docs/DATABASE.md). All schema changes are migrations. `DatabaseSeeder` creates roles/permissions and local synthetic data only.

## Notifications and scheduled work

Local mail defaults to Laravel's `log` mailer, so no paid service is required. Configure SMTP in `.env` to send messages externally. Appointment reminders run hourly; follow-up and medicine-expiry alerts run daily. Run Laravel's scheduler in production:

```cron
* * * * * cd /path/to/medicore && php artisan schedule:run >> /dev/null 2>&1
```

For local development on Windows, run `php artisan schedule:work` in a second terminal to process scheduled reminders. For production database queues, run `php artisan queue:work --tries=3`. Use the `database` cache/session stores shown in `.env.example`, or explicitly configure equivalent stores for your deployment.

## Deployment checklist

1. Point the web server document root to `public/`; never expose the project root or `.env`.
2. Set production database, mail, URL, and encryption values; use `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, and `SESSION_SECURE_COOKIE=true`.
3. Run `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, and `php artisan storage:link`.
4. Make `storage/` and `bootstrap/cache/` writable by the PHP worker.
5. Configure the queue worker and scheduler, then run `php artisan config:cache`, `php artisan route:cache`, and `php artisan view:cache`.
6. Create the first production admin through a controlled deployment-only account process; do not run the local demo seeder in production.
7. Use TLS, database backups, access-controlled log retention, and restricted database credentials. Keep patient records and environment secrets out of source control.

## Screenshots

The `docs/screenshots/` directory is reserved for real application captures. Capture the dashboard and key workflows after installing and launching the application; no mock screenshots are included.

## Project layout

```text
app/Http/Controllers  Web and API endpoints
app/Models            Eloquent models and relationships
app/Policies          Patient and clinical access rules
app/Services          Appointment, consultation, billing, pharmacy, audit logic
database/migrations   MySQL schema source of truth
database/seeders      Roles and local synthetic fixtures
resources/views       Responsive Blade screens and PDF templates
public/css, public/js Static UI assets
routes                Web, API, and scheduler routes
tests/Feature         Authorization and workflow tests
docs                  API, database, authentication, and SEO documentation
```

## License

MIT. Review your organization's requirements before using this sample with real patient data.
#   m e d i c o r e  
 #   m e d i c o r e  
 #   m e d i c o r e  
 
