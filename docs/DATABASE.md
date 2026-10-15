# MediCore database

Laravel migrations define the schema. The production connection is MySQL 8; the feature suite uses SQLite in memory. Synthetic development records are created only by the seeder in local/testing environments.

```mermaid
erDiagram
    ROLES ||--o{ USERS : assigns
    ROLES }o--o{ PERMISSIONS : grants
    USERS ||--o| DOCTORS : profile
    SPECIALIZATIONS ||--o{ DOCTORS : classifies
    DOCTORS ||--o{ DOCTOR_SCHEDULES : works
    PATIENTS ||--o{ APPOINTMENTS : books
    DOCTORS ||--o{ APPOINTMENTS : attends
    APPOINTMENTS ||--o| CONSULTATIONS : produces
    PATIENTS ||--o{ CONSULTATIONS : receives
    DOCTORS ||--o{ CONSULTATIONS : records
    PATIENTS ||--o{ MEDICAL_RECORDS : owns
    CONSULTATIONS ||--o{ PRESCRIPTIONS : creates
    PRESCRIPTIONS ||--|{ PRESCRIPTION_ITEMS : contains
    MEDICINES ||--o{ PRESCRIPTION_ITEMS : prescribes
    MEDICINE_CATEGORIES ||--o{ MEDICINES : groups
    MEDICINES ||--o{ MEDICINE_BATCHES : stocked_as
    SUPPLIERS ||--o{ MEDICINE_BATCHES : provides
    MEDICINES ||--o{ STOCK_MOVEMENTS : tracks
    MEDICINE_BATCHES ||--o{ STOCK_MOVEMENTS : records
    PATIENTS ||--o{ INVOICES : billed
    APPOINTMENTS ||--o| INVOICES : charge
    INVOICES ||--|{ INVOICE_ITEMS : contains
    INVOICES ||--o{ PAYMENTS : paid_by
    USERS ||--o{ AUDIT_LOGS : performs
    USERS ||--o{ LOGIN_ACTIVITIES : signs_in
    PATIENTS ||--o{ MEDICAL_DOCUMENTS : stores
    USERS ||--o{ MEDICAL_DOCUMENTS : uploads
    CLINIC_SERVICES ||--o{ INVOICE_ITEMS : charges
```

## Table notes

- `roles`, `permissions`, `role_permissions`, `users`: staff identity and role permissions.
- `patients`, `doctors`, `specializations`, `doctor_schedules`: contact, care team, and weekday availability.
- `appointments`, `consultations`, `medical_records`: visits and clinical history. Consultation writes create a medical timeline record.
- `prescriptions`, `prescription_items`: medication orders attached to a consultation.
- `medicines`, `medicine_categories`, `suppliers`, `medicine_batches`, `stock_movements`: FEFO inventory and immutable movement history.
- `invoices`, `invoice_items`, `payments`: server-calculated charges, received payments, and refund ledger entries (`payments.type`).
- `clinic_settings`: currency, tax, clinic contact details, and invoice settings.
- `notifications`, `audit_logs`, `login_activities`, `user_invitations`, `sessions`, `password_reset_tokens`, `personal_access_tokens`: framework and operational records. Invitation tokens are stored as SHA-256 hashes and are single-use.

Foreign keys, unique identifiers, and indexes are defined in `database/migrations`. Appointment overlap checks lock the doctor row in a transaction; stock dispensing locks the medicine, prescription, and eligible batches; payments/refunds lock the invoice row.

## Local database location

This project uses MySQL by default. The connection is configured in the project-root `.env` file with `DB_CONNECTION=mysql` and `DB_DATABASE=medicore`. The database is managed by the MySQL server, so there is no `medicore` database file inside this repository. To see the server's storage directory, connect to MySQL and run `SELECT @@datadir;`. If you intentionally switch to SQLite, Laravel's SQLite database file is configured separately and can be named `database/database.sqlite`.

After pulling a schema change, apply additive migrations with:

```powershell
php artisan migrate
```

Do not run `migrate:fresh` against a database that contains records; it drops and recreates all application tables. `php artisan migrate --seed` is for local development when you also want the synthetic demo records.

## Backup and restore

Use `mysqldump` to create a consistent logical backup. Store backups outside `public/` and protect them like patient data. In PowerShell:

```powershell
New-Item -ItemType Directory -Force storage/app/backups
$backupFile = "storage/app/backups/medicore-$(Get-Date -Format yyyyMMdd-HHmmss).sql"
mysqldump --single-transaction --routines --triggers -h 127.0.0.1 -P 3306 -u root -p medicore > $backupFile
```

Restore into a clean or deliberately selected database using the MySQL client (or Adminer Import). In Windows Command Prompt, from the project directory:

```cmd
mysql -h 127.0.0.1 -P 3306 -u root -p medicore < storage\app\backups\medicore-backup.sql
```

Confirm the database name and backup timestamp before restoring. A restore replaces the target database's records. Keep several dated backups and periodically verify recovery using a separate test database.

The latest additive clinic-workflow migration also adds doctor experience and breaks, profile photo references, chronic conditions, login activities, private medical documents, clinic service prices, consultation notes, and medicine expiry alert timestamps.
