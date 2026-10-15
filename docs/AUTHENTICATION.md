# Authentication and staff setup

MediCore uses Laravel's session guard, database-backed users, Laravel's password broker, signed verification URLs, and database role permissions. Web forms keep CSRF protection enabled. Passwords use Laravel's hashed cast, login and sensitive email routes are throttled, and logout invalidates the session and regenerates its CSRF token.

## Local setup on Windows

1. Install PHP 8.3+, Composer, and MySQL 8. Enable the PHP extensions listed in the root README, including `pdo_mysql` and `intl`.
2. Create the `medicore` database and set the MySQL connection values in `.env`.
3. From PowerShell in the project directory, run:

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   php artisan serve
   ```

   If `.env` already exists, do not overwrite it with `Copy-Item`; update its database and mail settings instead. Local seeds create fictional test users only when `APP_ENV=local` or `testing`.

4. Open `http://127.0.0.1:8000`. The local demo user emails and passwords are:

   | Role | Email | Password |
   | --- | --- | --- |
   | Super Admin | `admin@medicore.test` | `MediCoreAdmin!2026` |
   | Doctor | `doctor@medicore.test` | `MediCoreDoctor!2026` |
   | Receptionist | `reception@medicore.test` | `MediCoreReception!2026` |
   | Pharmacist | `pharmacy@medicore.test` | `MediCorePharmacy!2026` |

   To seed only these four database accounts, without sample clinic or patient records, run `php artisan db:seed --class=DemoAccountsSeeder`. This seeder is restricted to `local` and `testing`; re-running it resets these demo passwords. These accounts are never created in production.

For a production or non-seeded installation, apply migrations and seed only role/permission records, then create the first administrator interactively:

```powershell
php artisan migrate --seed
php artisan medicore:make-admin
```

The command prompts for a unique email and a password of at least 12 characters. It refuses to create another Super Admin when one already exists. There is no production default administrator password.

## Registration, verification, and invitations

- Public registration is disabled by default. To enable it, set `MEDICORE_PUBLIC_REGISTRATION=true` in `.env`, then clear cached config with `php artisan config:clear`. New registrations receive the restricted `pending` role, cannot enter clinic modules, and remain inactive until an administrator changes their role and activates them.
- Public registration never accepts a role field. The server assigns the pending role. A signed email verification link expires after 60 minutes; verification does not approve or activate a public account. A Super Admin can then assign a staff role and activate the verified account in Staff accounts.
- Super Admins can invite doctors, receptionists, and pharmacists at **Staff accounts**. Invite links expire after `MEDICORE_INVITATION_EXPIRY_DAYS` (7 by default), are stored only as hashes, and can be accepted once. Acceptance verifies the invitee's email, sets their password, and activates the account.
- Admins can change staff roles and status, resend pending invitations, send password reset links, inspect last login and creation time, and open activity history. Changes are audited. A staff account cannot assign itself a role or edit a Super Admin account.
- The role/permission matrix is under **Role permissions**. The `role_permissions` table maps the permission names to each role; patient route middleware checks `patients.view` or `patients.manage`, while resource policies still enforce record ownership. Super Admin has full access.

## Email configuration

Local `.env.example` uses the `log` mailer, so email messages are written to `storage/logs/laravel.log` instead of being delivered. For delivery, configure SMTP in `.env`, for example:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_SCHEME=tls
MAIL_USERNAME=your-smtp-user
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS=clinic@example.com
MAIL_FROM_NAME="MediCore Clinic"
```

Then run `php artisan config:clear`. Do not commit real SMTP credentials. MediCore sends verification, password reset, invitation, deactivation, and password-changed emails.

## Production session and database settings

Set `APP_ENV=production`, `APP_DEBUG=false`, a unique `APP_KEY`, the production MySQL credentials, and HTTPS `APP_URL`. Set `SESSION_SECURE_COOKIE=true`; HTTP-only and `SameSite=Lax` are already the defaults. Keep public registration disabled unless the clinic explicitly needs it. Protect `.env`, the database, backups, and `storage/logs` as private operational data.

To apply this feature's additive invitation table migration after deployment:

```powershell
php artisan migrate --force
```

Run the requested authentication and application suite with `php artisan test` or `composer test`.
