# Medixa

Medixa is built from the ScanLink code base (cloned at ScanLink `9cfb8b0b`, no shared remote).

## Run locally (Docker)

```bash
cp .env.docker.example .env.docker      # then set APP_KEY (php artisan key:generate --show)
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan db:seed --class=MedixaDemoSeeder   # demo participants + logins
```

| Service | URL |
|---------|-----|
| Public site | http://localhost:8100 |
| Care app (login, dashboard) | http://localhost:8100/care |
| Mobile web app (installable) | http://localhost:8100/care/app |
| Public scan page (QR / NFC) | http://localhost:8100/m/{token} |
| API | http://localhost:8100/api/v1 (see `docs/api.md`) |
| Admin | http://localhost:8100/admin (Medixa group: participants, template, organisations, care users, orders, access log) |
| Mailpit | http://localhost:8126 |
| phpMyAdmin | http://localhost:8181 |
| MySQL (host) | 127.0.0.1:3318 (medixa / medixa) |

Ports differ from ScanLink's so both stacks can run side by side.
Demo logins are listed at the top of `database/seeders/MedixaDemoSeeder.php`. Levels 3-4 must set
up two-factor at first login (use any authenticator app).

| Login | Email | Password |
|---|---|---|
| Admin (`/admin/login`) | admin@yopmail.com | password |
| Level 4 (`/care/login`) | level4@yopmail.com | password |
| Level 3 | level3@yopmail.com | password |
| Level 2 | level2@yopmail.com | password |
| Level 1 | level1@yopmail.com | password |

yopmail.com inboxes are public. Use these accounts with demo data only, never with real participants.

## How the requirement is built

See `docs/medixa-assumptions.md` for each requirement and every decision taken.

## Settings (`.env.docker` / `config/medixa.php`)

The containers read `.env.docker` only when they are created. After changing it (for example adding
push or Stripe keys), run `docker compose up -d app queue scheduler` so the new values are picked up.

**Short links (QR + wristband).** Participant IDs use the same TinyURL service as ScanLink
(`tinyurl-service/`, see its README). Set `TINYURL_SERVICE_URL` and `TINYURL_SERVICE_KEY` in `.env.docker`,
recreate the containers, then run `php artisan medixa:short-links` once for existing participants. New
participants and replaced IDs get short links automatically; without the service the long links are used.

| Setting | Purpose |
|---|---|
| `MEDIXA_ENABLED_TEMPLATES` | ScanLink profile templates left visible (default `asset`) |
| `MEDIXA_SCANLINK_SITE` | `false` (default): the old ScanLink portal and marketing pages redirect to Medixa |
| `MEDIXA_2FA_REQUIRED_FROM_LEVEL` | Users at this level or above must use two-factor (default 3; 0 = optional) |
| `MEDIXA_PUBLIC_EMERGENCY_VIEW` | Emergency info visible on scan without login (default true) |
| `MEDIXA_VAPID_PUBLIC_KEY` / `MEDIXA_VAPID_PRIVATE_KEY` | Web Push keys (generated locally) |
| `STRIPE_KEY` / `STRIPE_SECRET` / `STRIPE_WEBHOOK_SECRET` | Stripe Checkout for ID orders; empty = pay by invoice. Local webhook: `stripe listen --forward-to http://localhost:8100/api/stripe/webhook` |
| `MEDIXA_FCM_CREDENTIALS` | Path to a Firebase service-account JSON, for push to native phone / watch apps |

Sections, fields, levels, default permissions, products and prices are in `config/medixa.php`.
The template (sections on/off, order, default permissions) can also be changed in admin.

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
