# Search and discovery setup

MediCore has a public product overview at `/`, a `robots.txt` endpoint, and an XML sitemap at `/sitemap.xml`. Keep `APP_URL` set to the public HTTPS site URL before deployment so canonical links and sitemap entries use the correct host.

The public page describes the application's existing clinic workflows: patient records, appointments, consultations and prescriptions, pharmacy inventory, billing, reports, and role-based access. It uses standard page metadata and a `SoftwareApplication` JSON-LD description. Google and other search engines decide independently whether to index a page or display enhanced results; structured data does not guarantee either outcome.

## GitHub repository details

Set the repository's About description and topics in GitHub's repository settings. Suggested description:

> Laravel clinic management system for patient records, appointment scheduling, prescriptions, pharmacy inventory, billing, and role-based staff access.

Suggested repository topics:

`clinic-management`, `clinic-management-system`, `clinic-software`, `healthcare`, `healthcare-management`, `medical-software`, `laravel`, `php`, `mysql`, `bootstrap`, `patient-management`, `patient-records`, `appointment-scheduling`, `appointment-management`, `prescription-management`, `pharmacy-inventory`, `pharmacy-management`, `inventory-management`, `medical-billing`, `role-based-access-control`

These values are suggestions for the repository owner to apply; a local README cannot update GitHub's repository metadata.

## Before publishing

- Set `APP_ENV=production`, `APP_DEBUG=false`, and `APP_URL` to the public HTTPS URL.
- Ensure the deployment exposes the root landing page and sitemap publicly.
- Keep login, registration, invitation, and staff application pages marked `noindex`.
- Do not put real patient, appointment, billing, or other private records on the public landing page or in the sitemap.
