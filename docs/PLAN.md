# gate-keep-er: plan

The ISO 27001 / NIS2 register app: who has access to what, every change, and who approved it.
Training and policy acknowledgements stay in edu-cate-ees. No ticketing (GLPI does that).

## Version 1: access register (A5-9, 5.11, 5.15, 5.18, 6.5, 7.2, 8.2)

**People**: employees (with or without an account), external partners, service accounts.
Account holders come from Entra ID; the rest are added by hand or from the Excel.

**Per person**, as in the Excel register: domain account and groups, VPN, M365 licence,
fileserver folders, ERP role, admin rights, other apps, access card, doors, start and leave date.
Each catalogue (groups, roles, licences, folders, apps) is a list you edit in the app.

**Doors**: three lists (sites, door groups, doors). A person can get any mix of single doors,
groups and whole sites. The app shows the resulting set of doors. Card numbers only, no PIN codes.

**Requests**
1. The employee files it, or their manager if the employee has no account.
2. The security officer approves or denies; their own requests are approved automatically.
3. The IT manager makes the change and marks it done. Only then does the register change.

**Joiners, movers, leavers**: a checklist per person. A leaver produces the list of
everything to revoke and the card to return (5.11, 6.5).

**Access review**: on a schedule, the security officer confirms or revokes what each person holds (5.18).

**Checks**: the same card or username twice, a leaver who still has access.

**History**: append-only, hash-chained audit trail. Excel and PDF export for auditors.

**Notifications**: Hub alerts and email ("waiting for approval", "approved", "denied",
"ready for IT"). People without email are reached through their manager.

## Later versions

| Version | Registers |
|---|---|
| 2: assets and suppliers | Asset inventory, supplier evaluation, network VLANs, vulnerability and update exceptions |
| 3: incidents (NIS2) | 24-hour report, 72-hour and final report, with deadline countdowns |
| 4: ISMS core | Risk assessment, Statement of Applicability, objectives, change management, document list, nonconformities and actions, legislation register, project security checklist |

The files in version 4 that are not Annex A (6.1, 6.2, 6.3, 7.5, 10.2) belong to the main
clauses of ISO 27001, so they are part of the app too.

## How it is built
Same shape as the other apps: Laravel 13, Blade, Alpine, Tailwind 4, SQLite or MySQL,
Greek and English, Entra sign-in, company pack for everything company-specific, Hub alerts from day one.
Real company data never goes into the repository; the demo pack is fictional.

## Decided
- A department's manager is set per department in the app.
- The existing Excel is imported once, on day one.
- The access review runs every 6 months.
- There is a read-only auditor role.
