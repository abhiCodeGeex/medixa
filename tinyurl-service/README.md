# TinyURL Service

A separate Laravel application that creates and serves short URLs for client applications.
ScanLink is the first client. It has its own database, its own users (sign up / log in) and
its own admin panel, and ScanLink talks to it only over the API.

## Run locally

```bash
docker compose up -d --build
docker compose exec app php artisan db:seed --force
```

The seeder creates the **ScanLink** client, an admin login and the client's API key, and
prints them once.

- Admin panel: http://localhost:8020/admin (sign up at `/admin/register`)
- API: http://localhost:8020/api/v1
- Short links: http://localhost:8020/{code}

## API

Every request sends the client's key as a Bearer token.

`POST /api/v1/short-urls`

| Field         | Required | Notes                                         |
|---------------|----------|-----------------------------------------------|
| `url`         | yes      | http or https only, max 2048 characters       |
| `external_id` | no       | the caller's own reference (ScanLink: profile id) |

Returns `201` with the new link, or `200` with the existing one when the same `url` and
`external_id` were sent before:

```json
{
  "data": {
    "code": "7K3QX9M",
    "short_url": "http://localhost:8020/7K3QX9M",
    "long_url": "https://scanlink.com.au/acme/12345",
    "external_id": "12345",
    "is_active": true,
    "created_at": "2026-10-15T06:30:00+00:00"
  }
}
```

`GET /api/v1/short-urls/{code}` returns one of the client's own links.

`401` for a missing, wrong or deactivated key; `422` for an invalid URL.

## Codes

7 characters from the digits and A-Z without I, L, O and U. A code typed in lowercase, or
with O / I / L for 0 / 1, still opens the link. A deactivated or unknown code returns 404.

## Connecting ScanLink

In ScanLink's `.env`:

```
TINYURL_SERVICE_URL=http://host.docker.internal:8020
TINYURL_SERVICE_KEY=<the key printed by the seeder>
```

then `php artisan config:clear`. With both set, ScanLink asks this service for QR short
links instead of the TinyURL API, and saves the returned `short_url` in `profiles.shorturl`
as before. Leave them empty and ScanLink behaves exactly as it does today.

## Tests

```bash
docker compose exec app php vendor/bin/phpunit
```
