# MediCore Clinic Management System

MediCore brings patient records, appointments, consultations, prescriptions, pharmacy inventory, and billing into one role-based clinic management application. Built with Laravel and MySQL, it gives clinic staff access to their workflows through a responsive web interface and a Sanctum-authenticated API.

## Contents

- [Features](#features)
- [Roles](#roles)
- [Technology](#technology)
- [Requirements](#requirements)
- [Installation](#installation)
- [Demo accounts](#demo-accounts)
- [API](#api)
- [Tests](#tests)
- [Scheduled tasks](#scheduled-tasks)
- [Production](#production)
- [GitHub topics](#github-topics)
- [Project structure](#project-structure)

## Features

- Patient profiles, medical history, allergies, and private document uploads.
- Doctor profiles, specializations, work schedules, and appointment availability.
- Appointment booking, calendar views, rescheduling, cancellations, and conflict checks.
- Consultation records and prescriptions linked to visits.
- Batch-level pharmacy inventory, expiry tracking, and stock movement history.
- Invoices, partial payments, refunds, receipts, and printable documents.
- Role-based access, dashboards, reports, CSV exports, alerts, and audit history.

## Roles

| Role | Main access |
| --- | --- |
| Super Admin | User access, permissions, clinic settings, and system-wide workflows |
| Doctor | Patient information, appointments, consultations, and prescriptions |
| Receptionist | Patient registration, appointments, and billing workflows |
| Pharmacist | Medicine catalog, pharmacy inventory, and stock movements |

## Technology

| Component | Stack |
| --- | --- |
| Backend | PHP 8.3+, Laravel 13 |
| Database | MySQL 8 |
| Web interface | Blade, Bootstrap 5, HTML, CSS, JavaScript |
| API authentication | Laravel Sanctum |
| Documents and charts | DomPDF, FullCalendar, Chart.js |

Frontend assets are served from `public/` or public CDNs. Node.js and an asset build step are not required.

## Requirements

- PHP 8.3+ with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `intl`, `dom`, `xml`, `ctype`, `tokenizer`, and `bcmath` enabled.
- Composer 2.
- MySQL 8.

## Installation

These steps use Windows PowerShell.

### 1. Create a database

Run in MySQL or Adminer:

```sql
CREATE DATABASE medicore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

MediCore stores application data in MySQL, not in a project-local SQLite file.

### 2. Install dependencies

From the project directory:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Skip `Copy-Item` if `.env` already exists. Configure the database values in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=medicore
DB_USERNAME=root
DB_PASSWORD=
```

Use the MySQL username and password configured on your machine.

### 3. Migrate and run

```powershell
php artisan migrate
php artisan storage:link
php artisan serve
```

Open http://127.0.0.1:8000. The public overview is at `/`; sign in at `/login`.

### Optional: create demo accounts

```powershell
php artisan db:seed --class=DemoAccountsSeeder
```

This seeder works only in `local` and `testing`. It creates the four demo users and their roles without adding sample patient or clinic records. The general `DatabaseSeeder` adds fictional development records; avoid `php artisan migrate --seed` if you do not want those fixtures.

Public self-registration is disabled by default. To enable it locally, set `MEDICORE_PUBLIC_REGISTRATION=true` in `.env`.

## Demo accounts

Run `DemoAccountsSeeder` before using these local/testing credentials:

| Role | Email | Password |
| --- | --- | --- |
| Super Admin | `admin@medicore.test` | `MediCoreAdmin!2026` |
| Doctor | `doctor@medicore.test` | `MediCoreDoctor!2026` |
| Receptionist | `reception@medicore.test` | `MediCoreReception!2026` |
| Pharmacist | `pharmacy@medicore.test` | `MediCorePharmacy!2026` |

These are development credentials only. Re-running the seeder resets their passwords. Never seed or use them in production.

## API

API routes are defined in [`routes/api.php`](routes/api.php). Obtain a Sanctum token with `POST /api/auth/login`, sending `email` and `password` as JSON. Use the returned token in `Authorization: Bearer <token>` and send `Accept: application/json` on authenticated requests. API access requires an active, verified account and the relevant permission.

## Tests

The test suite uses an in-memory SQLite database. Run it with:

```powershell
composer test
```

## Scheduled tasks

Appointment reminders run hourly; clinical alerts run daily. For local development, run the scheduler in another PowerShell window:

```powershell
php artisan schedule:work
```

In production, configure Laravel's scheduler to run `php artisan schedule:run` every minute. If database queues are enabled, run a worker with `php artisan queue:work --tries=3`. The local mailer writes messages to the Laravel log; configure SMTP in `.env` to send email.

## Production

- Point the web server document root to `public/`; do not expose the project root or `.env`.
- Set `APP_ENV=production`, `APP_DEBUG=false`, and a public HTTPS `APP_URL`.
- Configure production database, mail, session, cache, and queue settings with restricted credentials.
- Deploy with `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, and `php artisan storage:link`.
- Configure the queue worker and scheduler; make `storage/` and `bootstrap/cache/` writable by PHP.
- Never run the demo seeder in production. Back up the database and protect patient records and logs.

## GitHub topics

Suggested repository About topics:

`clinic-management`, `clinic-management-system`, `clinic-software`, `healthcare`, `healthcare-management`, `medical-software`, `laravel`, `php`, `mysql`, `bootstrap`, `patient-management`, `patient-records`, `appointment-scheduling`, `appointment-management`, `prescription-management`, `pharmacy-inventory`, `pharmacy-management`, `inventory-management`, `medical-billing`, `role-based-access-control`

## Project structure

```text
app/Http/Controllers  Web and API endpoints
app/Models            Eloquent models
app/Policies          Authorization policies
app/Services          Clinic and billing workflows
database/migrations   Database schema
database/seeders      Roles and local seed data
resources/views       Blade screens and document templates
routes                Web, API, and scheduled-task routes
tests                 Feature and unit tests
```

The project metadata declares the MIT license in `composer.json`.
