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
```

## Table notes

- `roles`, `permissions`, `role_permissions`, `users`: staff identity and role permissions.
- `patients`, `doctors`, `specializations`, `doctor_schedules`: contact, care team, and weekday availability.
- `appointments`, `consultations`, `medical_records`: visits and clinical history. Consultation writes create a medical timeline record.
- `prescriptions`, `prescription_items`: medication orders attached to a consultation.
- `medicines`, `medicine_categories`, `suppliers`, `medicine_batches`, `stock_movements`: FEFO inventory and immutable movement history.
- `invoices`, `invoice_items`, `payments`: server-calculated charges, received payments, and refund ledger entries (`payments.type`).
- `clinic_settings`: currency, tax, clinic contact details, and invoice settings.
- `notifications`, `audit_logs`, `sessions`, `password_reset_tokens`, `personal_access_tokens`: framework and operational records.

Foreign keys, unique identifiers, and indexes are defined in `database/migrations`. Appointment overlap checks lock the doctor row in a transaction; stock dispensing locks the medicine, prescription, and eligible batches; payments/refunds lock the invoice row.
