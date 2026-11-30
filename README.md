# Medixa

Medixa is built from the ScanLink code base (cloned at ScanLink `9cfb8b0b`, no shared remote).

## Run locally (Docker)

```bash
cp .env.docker.example .env.docker      # then set APP_KEY (php artisan key:generate --show)
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan migrate --seed
```

| Service | URL |
|---------|-----|
| Site / portal login | http://localhost:8100 |
| Admin | http://localhost:8100/admin |
| Mailpit | http://localhost:8126 |
| phpMyAdmin | http://localhost:8181 |
| MySQL (host) | 127.0.0.1:3318 (medixa / medixa) |

Ports differ from ScanLink's so both stacks can run side by side.

## Medixa settings (`config/medixa.php`)

- `brand.*` – name, logo, colours used by both Filament panels and the home page.
- `MEDIXA_ENABLED_TEMPLATES` – comma-separated `equipment_types.slag` values clients may use
  (default `asset`). Other ScanLink templates stay in the code and database but are hidden
  from menus and the type picker, and their create URL returns 404.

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
