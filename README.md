# Mavira Health

Mavira Health is built from the ScanLink code base (cloned at ScanLink `9cfb8b0b`, no shared remote).

## Run locally (Docker)

```bash
cp .env.docker.example .env.docker      # then set APP_KEY (php artisan key:generate --show)
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan db:seed --class=MaviraDemoSeeder   # demo patients + logins
```

**Upgrading a copy from before the rename (December 2026)?** The database tables were called `medixa_*`. Back up, stop the queue worker, then run `php artisan mavira:upgrade-database` before `php artisan migrate`. Rename `MEDIXA_*` settings in `.env` to `MAVIRA_*`. `docker-compose.yml` now uses a new database volume (`mavira_mysql_data`), database name and login, so load a dump of the old database into it first.

| Service | URL |
|---------|-----|
| Public site | http://localhost:8100 |
| Care app (login, dashboard) | http://localhost:8100/care |
| Mobile web app (installable) | http://localhost:8100/care/app |
| Public scan page (QR / NFC) | http://localhost:8100/m/{token} |
| API | http://localhost:8100/api/v1 (see `docs/api.md`) |
| Admin | http://localhost:8100/admin (Mavira Health group: owners (with their users and patients), patients, template settings, access log, orders) |
| Mailpit | http://localhost:8126 |
| phpMyAdmin | http://localhost:8181 |
| MySQL (host) | 127.0.0.1:3318 (mavira / mavira) |

Ports differ from ScanLink's so both stacks can run side by side.
Accounts: **Admin > Owners > Users**. Owners (providers / coordinators) own patients and add their
own users; each user has a role (Family, Carer or Doctor) and optionally Edit Profile, and sees the
patients the owner assigned to them. Demo logins are listed at the top of
`database/seeders/MaviraDemoSeeder.php` (password `password` for all). The owner and users with Edit
Profile must set up two-factor at first login (use any authenticator app).

| Login | Email | Account |
|---|---|---|
| Admin (`/admin/login`) | admin@yopmail.com | Admin |
| Owner (`/care/login`) | level4@yopmail.com | Owner (Sarah Mitchell, owns the 4 demo patients) |
| Doctor | level3@yopmail.com | User – Doctor + Edit Profile, all 4 patients |
| Carer | level2@yopmail.com | User – Carer, all 4 patients |
| Family | level1@yopmail.com | User – Family, Alex Smith only |

yopmail.com inboxes are public. Use these accounts with demo data only, never with real patients.

## How the requirement is built

See `docs/mavira-assumptions.md` for each requirement and every decision taken.

## Settings (`.env.docker` / `config/mavira.php`)

The containers read `.env.docker` only when they are created. After changing it (for example adding
push or Stripe keys), run `docker compose up -d app queue scheduler` so the new values are picked up.

**Short links (QR + wristband).** Patient IDs use the same TinyURL service as ScanLink
(`tinyurl-service/`, see its README). Set `TINYURL_SERVICE_URL` and `TINYURL_SERVICE_KEY` in `.env.docker`,
recreate the containers, then run `php artisan mavira:short-links` once for existing patients. New
patients and replaced IDs get short links automatically; without the service the long links are used.

| Setting | Purpose |
|---|---|
| `MAVIRA_ENABLED_TEMPLATES` | ScanLink profile templates left visible (default `asset`) |
| `MAVIRA_SCANLINK_SITE` | `false` (default): the old ScanLink portal and marketing pages redirect to Mavira Health |
| `MAVIRA_2FA_REQUIRED_FOR` | Who must use two-factor: `owner`, `edit` (users with Edit Profile), comma-separated (default `owner,edit`; empty = optional) |
| `MAVIRA_PUBLIC_EMERGENCY_VIEW` | Sections ticked Public visible on scan without login (default true) |
| `MAVIRA_VAPID_PUBLIC_KEY` / `MAVIRA_VAPID_PRIVATE_KEY` | Web Push keys (generated locally) |
| `STRIPE_KEY` / `STRIPE_SECRET` / `STRIPE_WEBHOOK_SECRET` | Stripe Checkout for ID orders; empty = pay by invoice. Local webhook: `stripe listen --forward-to http://localhost:8100/api/stripe/webhook` |
| `MAVIRA_FCM_CREDENTIALS` | Path to a Firebase service-account JSON, for push to native phone / watch apps |

Sections, fields, roles, default ticks (Show / Public / Family / Carer / Doctor), products and prices
are in `config/mavira.php`. The patient template (default ticks, order) can also be changed in admin
(Template settings); owners change the ticks per patient.

---

# ScanLink Admin + minimal Client Portal (inherited notes)

Laravel + Filament application with:

## Admin (`/admin`)

Full admin panel (clients, orders, products, settings, etc.).

## Client portal (minimal)

| Feature | URL |
|---------|-----|
| Landing / Home (login) | `/` |
| Register | `/portal/register` |
| Portal after login | `/portal/account` (Edit user profile) |
| Edit profile | `/portal/account` |
| Login | form on `/` → `POST /portal-login` |
| Logout | portal sidebar Sign out → back to `/` |

**Not included:** code purchase UI beyond registration’s free-code grant, profiles CRUD, analytics, form builder, labels, marketing FAQ/pricing pages, etc.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
# Configure DB, then:
php artisan migrate
php artisan serve
```

- Public site / client login: `/`
- Admin: `/admin`
