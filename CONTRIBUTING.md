# Contributing

Thanks for helping! Issues and pull requests are welcome.

## Ground rules

- **Nothing company-specific in the engine.** Names, colours, lists, doors, departments and people belong in a *company pack* (see [docs/PACK_GUIDE.md](docs/PACK_GUIDE.md)). If you need a new kind of setting, add it to the pack format.
- **Every user-facing string goes through `lang/`.** Add it to both `lang/el` and `lang/en`.
- **Personal data is minimal and has an end.** Anything new that stores it needs a rule in `app/Services/Privacy.php` and a line on `/privacy`.
- **No external CDNs.** The app must work on an isolated network; bundle assets with Vite.
- **Permissions are checked on the server.** Hiding a button is not access control.
- **Evidence is append-only.** Never update or delete audit logs; record important actions with `Audit::log()` (with no names or emails in the metadata).

## Development

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan pack:install packs/demo
npm run build && php artisan serve
```

Before opening a pull request:

```bash
vendor/bin/pint
php artisan test
```
