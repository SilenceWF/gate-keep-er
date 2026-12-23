# Privacy (GDPR)

The controller is the company that runs the application. These are starting points; the DPO decides.

| Data | Why | Kept |
| --- | --- | --- |
| Name, work email, username, job title, department | to know whose access it is | while employed, then `record_years` |
| Access held and held before, access card number, doors | ISO 27001 A.5.15–A.5.18, A.7.2; NIS2 | `record_years` (default 5) after leaving, then anonymised |
| Requests, decisions, IT opinions, reasons | evidence of authorisation | same |
| Notifications | to tell people | `notification_days` (default 90) |
| Audit trail | evidence | kept; holds ids, not names, emails or card numbers; IP addresses are shortened |

Not kept: PIN codes, passwords of the systems listed, door or clock-in logs.

`php artisan privacy:prune` (nightly) enforces the periods. Each person can download their data at `/me/data`; the notice
is at `/privacy`. Do not write sensitive personal details in the free-text notes and reasons.
