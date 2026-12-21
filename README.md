# SarafBook

This is the system that was built as Atlas (repo fidatech/atlas). It replaced the earlier SarafBook code in
December 2026; that code is kept on the branches `v2-legacy` and `v1-legacy`. Inside the code the commands and
settings still use the name `atlas` (`php artisan atlas:demo`, `config/atlas.php`).

Sarafi accounting system: accounts, multi-currency double-entry ledger, exchange with profit and loss,
hawala in and out, expenses, statements. One Laravel application serves every client; each client has
its own database (stancl/tenancy). A central database holds clients, plans, subscriptions and imports.

Design and migration spec: see the "Sarafi system rebuild — design and migration spec" doc.

## Requirements

- PHP 8.3+ with `pdo_mysql`, `bcmath`, `mbstring`, `intl`
- MySQL 8 or MariaDB 10.6+ (the ledger uses MySQL features)
- A database user that can create databases (one per client) — or create them in cPanel and set the name

## Setup

```bash
composer install
npm ci && npm run build
cp .env.example .env && php artisan key:generate
# set DB_* (central database), CENTRAL_DOMAINS, TENANT_DB_PREFIX, LEGACY_STAGING_DB, ATLAS_CLIENT_DOMAIN
php artisan migrate
php artisan atlas:admin you@example.com --name="Your name"   # control panel user
```

Run these on the server as well:

- **Queue worker** for imports from the control panel: `php artisan queue:work --timeout=3600` (Supervisor, or a cPanel cron that starts it).
- **Scheduler** (subscription reminders): `* * * * * php artisan schedule:run`.
- **gzip or brotli** on HTML, CSS and JS (nginx `gzip on;` / Apache `mod_deflate`). Pages are 30–40 KB raw, about 6 KB compressed.
- **Upload size**: `upload_max_filesize` and `post_max_size` above the largest dump (Kochai is 70 MB).

## Deploying to sarafbook.com (cPanel)

Every push to `main` builds a release (`.github/workflows/release.yml`: composer `--no-dev` + CSS/JS) with `atlas.tgz`.
On the server, in cPanel → Terminal:

```bash
curl -fsSL https://raw.githubusercontent.com/fidatech/sarafbook/main/deploy/cpanel-install.sh | bash -s sarafbook.com
```

It installs or updates `~/atlas` from the latest release; the first run makes the databases, the cPanel API token,
the `.env`, the control panel login (`~/atlas-admin-login.txt`) and `demo.sarafbook.com`.
`deploy/cpanel-clean.sh <main domain>` backs up and empties an account before the first install.

Alternatively, over SSH from GitHub:

`.github/workflows/deploy.yml` runs when `.github/deploy` changes on `main`. Its first line:

| Line | What happens |
| --- | --- |
| `check` | Lists the account (domains, databases, folders, PHP, DNS). Changes nothing |
| `clean sarafbook.com` | Backs up to `~/backup-before-atlas-<date>` (files, every database, cron), then removes the old website files and folders, databases and their users, subdomains and cron jobs. Mail, certificates and SSH keys stay. Only the domain's own folder when sarafbook.com is not the account's main domain |
| `deploy` | Builds on GitHub, sends one archive, installs in `~/atlas`, points the domain's folder at `~/atlas/public`, creates the databases through the cPanel API the first time, migrates, adds the cron line (scheduler and import worker) |

Secrets: `PROD_SSH_HOST`, `PROD_SSH_USER`, `PROD_SSH_KEY` (optional `PROD_SSH_PORT`, `PROD_SSH_KNOWN_HOSTS`).
On cPanel, client databases and `<client>.sarafbook.com` subdomains are created through the cPanel API (`app/Tenancy`).
The first deploy writes the control panel login to `~/atlas-admin-login.txt` on the server and creates `demo.sarafbook.com`.

## The app

| Where | Who | What |
| --- | --- | --- |
| `https://<client>.<ATLAS_CLIENT_DOMAIN>` | Client staff | Home (cash per currency), accounts and statements, credit/debit, transfer, exchange, hawala, expenses, reports, notifications, settings |
| `https://<central domain>/admin` | You | Clients, domains, plans, subscriptions and payments, old-system import |

- Languages: Dari (default), Pashto, English. The company sets its default in Settings; each user can pick their own (sign-in page, Profile, More). RTL for Dari and Pashto. Strings live in `lang/*.json`.
- Roles: Owner (everything), Manager, Cashier, Viewer; permissions per role are editable in Settings.
- Notifications (bell, polled once a minute while the tab is open): entries added, edited, deleted or restored by
  someone else, incoming hawalas waiting to be paid, subscription ending. Each user chooses what they receive.
- Slow connections (20 kbps): one-time download about 165 KB compressed (CSS 14 KB, Livewire 86 KB, font 64 KB),
  cached by the service worker; after that a page is about 6 KB and an action 1–3 KB. Installable on phones (PWA).

### How each screen posts

| Screen | Lines (credit = جمع, debit = بنام) |
| --- | --- |
| Credit / debit | account ± amount; other side: cash, or non-cash clearing when "into the cash" is off |
| Transfer | from-account debit, to-account credit |
| Exchange | customer gives X of A, gets Y of B; cash or the customer's account moves; FX position takes the other side; profit = X − Y in USD at today's rates |
| Hawala out | cash (or customer) debit amount + commission; partner credit amount; commission income credit |
| Hawala in | nothing until paid; then partner debit amount + commission, cash (or customer) credit amount |
| Expense | expense account debit, cash credit |
| Delete / edit | delete = void (kept, out of balances, restorable); edit = void + corrected entry |

## Importing a client from the old system

```bash
# Pre-check only: load the dump into the staging database and list counts and problems
php artisan atlas:import-legacy kochai /path/to/kochai.sql --precheck

# Import (creates the client if needed). Wipes the client database, imports, reconciles.
php artisan atlas:import-legacy kochai /path/to/kochai.sql --create="Kochai" --domain=kochai.example.com \
    --currency=18=KWD --rate=EUR=0.92 --report=storage/app/kochai-import.json
```

Or from the control panel: client → *Import old system* → upload → check the pre-check and currencies →
type the client id → *Start import* (runs on the queue worker).

The import writes into a separate work database (`<client db>_import`). After writing, it compares the old and
new data to the exact figure. Only if every check passes are the tables swapped into the client's database in
one `RENAME TABLE`; the previous data is kept in `<client db>_before_<date>`. If anything differs, the work
database is dropped and the client's data is untouched:

| Check | Meaning |
| --- | --- |
| Account balances | Every account × currency, credit − debit, old vs new |
| Cash per currency | Old: active rows with `is_safe = 1`; new: the cash account |
| Statement lines and running balances | Every statement line in statement order, amount and running balance |
| Deleted rows | Count and total of deleted rows vs voided transactions |
| Every transaction balances | Debits = credits per transaction and currency |
| Balance cache | `account_balances` equals the sum of lines |
| Hawalas, exchanges | Count and total per direction / currency |
| Users | Same password hash, so old passwords work |

Tested against 7 client dumps (Kochai 110,721 ledger rows in 21 s): every check passes.

## Code map

| Path | What |
| --- | --- |
| `app/Services/Ledger/Ledger.php` | The only way money moves: balanced posting, void, restore, balance cache |
| `app/Services/Ledger/Statement.php` | Account statement with running balance |
| `app/Services/Ledger/Posting.php` | Business operations (entry, transfer, exchange, hawala, expense, void, edit) and their notifications |
| `app/Livewire/Tenant/*`, `resources/views/livewire/tenant` | Client screens |
| `app/Livewire/Admin/*`, `app/Http/Controllers/Admin` | Control panel |
| `app/Notifications/LedgerActivity.php` | In-app notifications (stored as data, shown in the reader's language) |
| `resources/css/app.css`, `public/icons.svg`, `public/sw.js` | Design tokens, icon sprite, service worker |
| `app/Services/Tenancy/TenantSetup.php` | System accounts, grades, roles and permissions for a client database |
| `app/Services/LegacyImport/*` | SQL dump loader, pre-check, importer, reconciler |
| `database/migrations` | Central database |
| `database/migrations/tenant` | Client database |
| `tests/Fixtures/legacy-sample.sql` | Small old-system dump with every edge case found in client data |

## Tests

```bash
php artisan test   # needs MySQL/MariaDB configured in .env
```
