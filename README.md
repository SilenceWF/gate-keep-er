# gate-keep-er

**Who has access to what, who approved it, and every change since.** An access register for ISO/IEC 27001:2022 and NIS2:
domain groups, VPN, licences, folders, ERP roles, admin rights, applications, access cards and doors. Each company runs it
with its own lists, doors, departments and look, edited in **Admin** or shipped as a **company pack**.

[Ελληνικά](README.el.md) · [Company pack guide](docs/PACK_GUIDE.md) · [Hosting](docs/HOSTING_UBUNTU.md) ·
[Hub alerts](docs/HUB.md) · [Privacy (GDPR)](docs/PRIVACY.md) · [Plan](docs/PLAN.md) · [Security](SECURITY.md) ·
[Contributing](CONTRIBUTING.md)

## What it does (version 1)

| | ISO/IEC 27001 Annex A |
| --- | --- |
| **Register** of employees (with or without an account), external partners and service accounts | 5.15, 5.16 |
| **Requests**: the employee, or their manager if they have no account → the security officer approves (IT can be asked first) → IT makes the change → only then does the register change | 5.18, 8.2 |
| **Doors**: sites, door groups and single doors; the resulting doors are shown per person. Card numbers, never PIN codes | 7.2 |
| **Leavers**: one button lists everything to remove, including the card | 5.11, 6.5 |
| **Access review** every 6 months (configurable): confirm or remove | 5.18 |
| **Checks**: duplicate cards and usernames, leavers who still have access | 5.15 |
| **History**: append-only, hash-chained audit trail; Excel export; a signed-off PDF per person | 8.15 |

Also: import from the Excel file you kept by hand, Microsoft Entra ID sign-in and directory sync, email through Microsoft
Graph, alerts in the company Hub, Greek and English, light and dark.

Planned next: assets and suppliers, then NIS2 incident reports (24 h / 72 h / final), then the management-system registers
([plan](docs/PLAN.md)). Training and policy acknowledgement belong to a training system; tickets belong to a helpdesk.

## Roles

| Role | Can |
| --- | --- |
| `admin` (security officer) | approve, correct the register, record leavers, run reviews, set up |
| `it` | see the register, make approved changes, give an opinion when asked |
| `auditor` | see everything, change nothing |
| `member` | ask for themselves; a department's manager also asks for those without an account |

## Try it

PHP 8.3+ with `intl`, `zip`, `xml`, `gd`, `mbstring`, `fileinfo`, `pdo_sqlite` (or `pdo_mysql`); Composer; Node 20+.

```bash
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan pack:install packs/demo
php artisan serve
```

Open http://localhost:8000. Demo accounts, password `password`, all `@helios-foods.example`: `admin`, `it`, `auditor`,
`production` (a manager), `operator` (an employee). The demo company and everyone in it are fictional.

## Production

1. Make your pack: copy `packs/_skeleton`, fill it in ([guide](docs/PACK_GUIDE.md)), keep it private, then
   `php artisan pack:install packs/<your-company>`.
2. In the Entra admin centre register a **new app**: redirect URI (Web) `<APP_URL>/auth/microsoft/callback`, a client
   secret, delegated `User.Read`. Put `MICROSOFT_CLIENT_ID`, `MICROSOFT_CLIENT_SECRET` and `MICROSOFT_TENANT_ID` in
   `.env`, and set `ENABLE_LOCAL_AUTH=false` once it works.
3. Email: `MAIL_MAILER=graph`, `MAIL_FROM_ADDRESS=<one shared mailbox>`, restricted to that mailbox with Exchange Online
   *RBAC for Applications*. Then **Admin → Settings**: send a test and turn sending on.
4. Directory sync (optional): Graph application permission `User.Read.All`, then **Admin → Settings**.
5. Run the scheduler every minute (`php artisan schedule:run`): review reminder, Hub alerts, retention, directory sync.
6. Serve over HTTPS ([Ubuntu guide](docs/HOSTING_UBUNTU.md), or `docker compose up -d --build`).
7. Back up the database and `.env`.

## Tech

Laravel 13, PHP 8.3, Blade with Alpine.js, Tailwind CSS 4, Dompdf, PhpSpreadsheet, Laravel Socialite.
Everything is bundled; nothing is loaded from a CDN.

## License

[Apache License 2.0](LICENSE). See [NOTICE](NOTICE).
