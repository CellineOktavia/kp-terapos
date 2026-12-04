# TERAPOS deployment guide

This guide deploys the Laravel application from the `terapos` subfolder while
keeping SQLite, application storage, and backups on persistent storage. Do not
point the web server at the repository root.

## Runtime and build requirements

- PHP `^8.3` (the Composer manifest currently requires this) with the extensions
  required by Laravel and the installed packages. Confirm on the target host
  with `composer check-platform-reqs --no-dev`; SQLite deployments also need
  `pdo_sqlite` and `sqlite3`.
- Composer 2.
- Node.js supported by the installed Vite 8 release (use a current Node 22 LTS
  or newer) and npm, for the production asset build.
- A persistent writable directory outside the public document root for the
  SQLite database and private storage.

Composer dependencies include Laravel Framework, Sanctum, and
`barryvdh/laravel-dompdf`. DOMPDF generates reports/PDFs in the application;
do not expose generated/private files through the public document root.
Business timestamps are presented in WIB (`Asia/Jakarta`) through
`App\Support\BusinessTime`; keep Laravel's UTC storage behavior so persisted
timestamps remain consistent.

## Subfolder and document root

Set the web server document root to:

```text
<deployment>/terapos/public
```

Only this `public` directory should be web-accessible. Keep `.env`, the SQLite
file, `vendor`, source code, `storage/app/private`, and backups outside the
document root. If users access the app at a URL prefix such as `/terapos`, make
the web-server alias/reverse proxy preserve that prefix and set `APP_URL` to the
external HTTPS URL including the prefix. Verify generated asset, login, and
PDF URLs in the target proxy configuration before production.

## Environment and persistent data

Create a production `.env` on the host; do not copy credentials into source
control. Set at minimum:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://example.com/terapos
APP_KEY=

DB_CONNECTION=sqlite
DB_DATABASE=/var/lib/terapos/data/terapos.sqlite
DB_FOREIGN_KEYS=true

SESSION_DRIVER=database
SESSION_LIFETIME=120
CACHE_STORE=file
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
```

Generate `APP_KEY` on the host once with `php artisan key:generate`; keep it
stable across releases and backups. Never publish it or reuse the example/test
key. Protect `.env` with restrictive file permissions.

Create the parent directories and grant the PHP-FPM/web process write access to
the SQLite file and its directory. SQLite may create `-wal` and `-shm` files
beside the database, so the directory must remain writable. Keep the database
outside `public`, preserve it across releases, and do not replace or copy it
while requests are writing to it. Enable foreign keys and retain the same
database path for all application processes.

Keep `storage` persistent and writable for logs, compiled views, sessions,
private files, and backups. The configured local filesystem disk uses
`storage/app/private`; backup files must remain private and must be included in
the host's protected backup/retention policy. The database and its backups
contain business data and must not be committed or sent to external services.
An on-host backup is not a substitute for an independently protected disaster
recovery copy.

## Build and release

From the `terapos` directory, with dependencies installed and the host
environment configured:

```powershell
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Run the migration only after a verified, restorable backup and a production
staging check. The legacy-schema cleanup migration is guarded and will stop
instead of deleting any data or references it detects.

The current dashboard loads Chart.js from jsDelivr at runtime. Permit that
static asset origin in the browser/network and any Content Security Policy, or
bundle and self-host Chart.js before deployment where third-party asset requests
are not acceptable. Blade views also reference Bootstrap, Bootstrap Icons,
Select2, and Google Fonts through their respective CDNs. The Vite font plugin
uses Bunny Fonts during the asset build unless font assets are provided locally.
Review these browser/build dependencies against the deployment's network and
Content Security Policy. They are static asset requests; do not put credentials
or business data into asset URLs or send database content to their providers.

After each release, verify login, dashboard charts, sales and receiving flows,
WIB timestamps, report filters, and PDF output using a non-production account.
Check logs for database lock, permission, missing-asset, and PDF rendering
errors.

## Deployment checklist

- [ ] Production `.env` is host-only; `APP_KEY` is unique and stable.
- [ ] `APP_DEBUG=false`, HTTPS, and the correct external `APP_URL` are set.
- [ ] Web document root resolves to `terapos/public`, not the project root.
- [ ] PHP extensions and Composer platform requirements pass.
- [ ] Vite assets are built and `public/build/manifest.json` is present.
- [ ] Persistent SQLite path is outside the document root; foreign keys are on.
- [ ] `storage` and the database directory have least-privilege write access.
- [ ] Database backup was verified and can be restored before migration.
- [ ] `sessions`, cache, and queue configuration matches the chosen persistent
  runtime; run a queue worker if queued work is enabled.
- [ ] DOMPDF and Chart.js work in the production network/CSP configuration.
- [ ] No database, backup, `.env`, or owner price master is staged for Git.
