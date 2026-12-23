# Company pack guide

A **company pack** is a folder that makes the application yours. Start from `packs/_skeleton` (minimal) or `packs/demo`
(fictional, complete). Keep yours private: `packs/*` is git-ignored here.

```
packs/my-company/
├── pack.yaml          required
├── departments.yaml   teams
├── catalog.yaml       the lists: domain groups, licences, folders, roles, applications…
├── doors.yaml         sites, doors and door groups
├── import.yaml        optional: how to read your Excel
├── people.csv         sign-in accounts; at least one administrator on a new installation
└── branding/logo.svg  optional
```

```bash
php artisan pack:install packs/my-company --validate-only   # lists every problem, changes nothing
php artisan pack:install packs/my-company                   # installs or updates
```

A zipped folder can be uploaded on the first-run screen or in **Admin → Settings**. Installing again only **adds** list
entries and doors: nothing is removed, what an admin switched off stays off, and the register is not touched.

## pack.yaml

| Key | Meaning |
| --- | --- |
| `slug`, `company.name`, `locales` | Required. |
| `company.legal_name`, `contact_email`, `privacy_contact`, `frameworks` | Shown in the footer, emails and `/privacy`. |
| `default_locale`, `timezone` | `el`, `Europe/Athens`. |
| `branding.logo`, `favicon`, `font`, `colors.light` / `colors.dark` | Colours: `primary`, `primary_dark`, `on_primary`, `header`, `canvas`, `surface`. |
| `review_months` | How often the access review is due (default 6). |
| `retention.record_years`, `retention.notification_days` | See [PRIVACY.md](PRIVACY.md). |

## departments.yaml

`- { key: it, name: { el: "Πληροφορική", en: "IT" }, color: "#2563EB" }`

## catalog.yaml

Each list has a `key`, a `name` and `items` (a name, or `{ name, description }`). Admins can add lists and entries later.

## doors.yaml

`sites:` each with its `doors:`; `groups:` each naming doors from the sites above.

## people.csv

`name,email,role,departments,job_title,password`. Roles: `member`, `it`, `auditor`, `admin`. Departments by key, separated
by `;`, with `*` after the one the person manages. Leave `password` empty when people sign in with Microsoft 365. People
without an account are not listed here: add them in **Register**, or import them.

## import.yaml

See `packs/_skeleton/import.yaml`. **Admin → Import** shows what would happen before anything is written, including new
doors and list entries it would create, which is where typos in the file show up. Add them under `aliases`, or fix the file.
