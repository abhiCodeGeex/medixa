# Medixa API v1

JSON API for the Medixa mobile web app (`/care/app`) and native phone / watch apps.

- Base URL: `https://<host>/api/v1` (local Docker: `http://localhost:8100/api/v1`)
- Auth: Laravel Sanctum personal access tokens: `Authorization: Bearer <token>`
- Always send `Accept: application/json`.
- Rate limits: 120 requests/minute per token; `POST /auth/token` 20/minute per IP plus a lockout
  after 5 failed attempts per email + IP for 60 seconds; `POST /scan` 30/minute.
- Routes: `routes/api/medixa-v1.php`. Controllers: `app/Http/Controllers/Api/V1`. Tests:
  `tests/Feature/Medixa/Api`.

## Auth flow

```
POST /auth/token {email, password, device_name}
  ├─ 422 invalid_credentials              wrong email / password
  ├─ 403 email_unverified                 confirm the email first (link in the welcome email)
  ├─ 403 two_factor_setup_required        level >= MEDIXA_2FA_REQUIRED_FROM_LEVEL on any participant
  │                                       and 2FA is off: turn it on at /care/settings/two-factor
  ├─ 422 two_factor_required              2FA is on: send again with "code" (6 digits) or
  │                                       "recovery_code" (one-time)
  └─ 201 {token, token_type, user}
```

The same two 403 checks run on every authenticated request, so a token stops working if the
account later needs two-factor and does not have it. A revoked / unknown token gets `401`.

One token per device: `device_name` names it (e.g. "Anna's iPhone", "Galaxy Watch").
Tokens do not expire; `POST /auth/logout` revokes the token used for the call.

```bash
curl -X POST https://medixa.example/api/v1/auth/token \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"anna@example.com","password":"secret","device_name":"Anna iPhone"}'
# 422 {"error":"two_factor_required","message":"Enter the 6-digit code from your authenticator app."}

curl -X POST https://medixa.example/api/v1/auth/token \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"anna@example.com","password":"secret","device_name":"Anna iPhone","code":"123456"}'
# 201 {"token":"12|Xy...","token_type":"Bearer","user":{"id":5,"name":"Anna","email":"anna@example.com","email_verified":true,"two_factor_enabled":true}}
```

## Errors

| Status | Body | When |
| --- | --- | --- |
| 401 | `{"message":"Unauthenticated."}` | no / revoked token |
| 403 | `{"error":"email_unverified","message":...}` | email not confirmed |
| 403 | `{"error":"two_factor_setup_required","message":...}` | 2FA required for the user's level but off |
| 403 | `{"error":"no_access","message":...}` or `{"message":...}` | no access to the participant / section |
| 404 | `{"error":"unknown_id" \| "id_inactive", ...}` (scan) or `{"message":...}` | not found |
| 422 | `{"message":..., "errors":{"field":["..."]}}` | validation |
| 422 | `{"error":"invalid_credentials" \| "two_factor_required", ...}` | login |
| 429 | `{"error":"too_many_attempts","retry_after":60}` or `{"message":"Too Many Attempts."}` | rate limit |

Lists are paginated Laravel-style: `{"data":[...], "links":{...}, "meta":{"current_page":1,"last_page":3,"per_page":50,"total":120}}`
(`?page=2`, `?per_page=` up to 100).

## Endpoints

### `POST /auth/logout`
Revokes the current token. `200 {"message":"Signed out."}`

### `GET /me`
```json
{
  "user": {"id": 5, "name": "Anna", "email": "anna@example.com", "email_verified": true, "two_factor_enabled": true},
  "access": {"participants": 3, "highest_level": 2,
             "by_level": [{"level": 1, "label": "Family / carer", "participants": 1}, {"level": 2, "label": "Support worker", "participants": 2}, ...]},
  "organisations": [{"id": 1, "name": "Sunrise Care", "level": 2, "level_label": "Support worker", "is_owner": false}]
}
```

### `GET /participants?q=smith`
Participants the user holds any level on (direct grant or organisation membership), sorted by
name. `q` matches first / last name (every word must match).
```json
{"data": [{
  "id": 12, "name": "Alex Smith", "first_name": "Alex", "last_name": "Smith", "initials": "AS",
  "status": "active", "status_label": "Active", "id_type": "qr_nfc", "id_type_label": "QR + NFC",
  "id_active": true, "level": 2, "level_label": "Support worker",
  "last_accessed_at": "2026-11-30T09:12:00+00:00",
  "photo_url": "https://medixa.example/api/v1/participants/12/photo?v=1a2b3c4d"
}], "links": {...}, "meta": {...}}
```
`photo_url` is null without a photo. Fetch it with the same Bearer header (any access level may
see the photo); show the initials when it fails.

### `GET /participants/{id}`
Participant + only the sections the user may view (template order). Logs a `view` with method
`app` in the access log. `403` without access.
```json
{"data": {
  "id": 12, "name": "Alex Smith", "...": "same fields as the list",
  "date_of_birth": "1994-03-12", "can_manage": false,
  "web_url": "https://medixa.example/care/participants/12",
  "sections": [
    {"key": "allergies", "label": "Allergies", "emergency": true, "records": false,
     "actions": ["view"],
     "fields": [
       {"name": "allergies", "label": "Allergies", "type": "textarea", "value": "Peanuts", "display": "Peanuts"},
       {"name": "adrenaline_autoinjector", "label": "Carries adrenaline auto-injector", "type": "boolean", "value": true, "display": "Yes"}
     ]},
    {"key": "documents", "label": "Documents", "records": false, "actions": ["view"],
     "fields": [{"name": "files", "label": "Documents", "type": "files", "display": "1 file",
                 "value": [{"name": "care-plan.pdf", "download_url": "https://medixa.example/care/participants/12/sections/documents/files/files/0"}]}]},
    {"key": "care_notes", "label": "Care notes", "records": true, "actions": ["view", "create"], "fields": []}
  ]
}}
```
- `actions`: what the user may do with the section (`view`, `create`, `edit`, `delete`). The API
  only reads sections; editing is on the website (`web_url`).
- Field `type`: text, textarea, date, select, boolean, phone, email, files. Empty values are
  `null`. `display` is a ready-to-show string.
- File `download_url` is the website download route (session login); native apps should open it
  in the browser.
- `records: true` (care notes) has no fields: use the care-notes endpoints.

### `GET /participants/{id}/photo`
The photo image (`image/jpeg|png|webp`), `403` without access, `404` when none.

### `POST /scan`
Resolves what a QR code / NFC tag holds to a participant.
```bash
curl -X POST https://medixa.example/api/v1/scan -H 'Authorization: Bearer 12|Xy...' \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"url":"https://medixa.example/m/AbC123...?t=nfc"}'
```
Body: `url` (the scanned URL `.../m/{token}` with or without `?t=nfc`) or `token` (the bare scan
token), optional `source` = `qr|nfc|manual` (otherwise taken from `?t=nfc`).

- `200 {"participant_id": 12, "source": "nfc", "participant": {...list fields...}}` - logs a
  `scan` (method `app`) and fires `ParticipantScanned` (method `app`), which drives scan alerts.
- `404 {"error":"unknown_id"}` not a Medixa code; `404 {"error":"id_inactive"}` ID switched off.
- `403 {"error":"no_access"}` the user has no level on this participant. (The public emergency
  view stays on the website at the scan URL.)

### `GET /participants/{id}/care-notes`
Needs `view` on the `care_notes` section. Newest first, 30 per page.
```json
{"data": [{"id": 9, "participant_id": 12, "category": "incident", "category_label": "Incident",
           "body": "Fell in the garden", "author": {"id": 5, "name": "Anna"}, "created_at": "2026-11-30T09:20:00+00:00"}],
 "can_create": true, "categories": {"general": "General", "health": "Health", "incident": "Incident", "medication": "Medication", "behaviour": "Behaviour"},
 "links": {...}, "meta": {...}}
```

### `POST /participants/{id}/care-notes`
Needs `create` on `care_notes`. Body `{"category": "incident", "body": "Fell in the garden"}`
(body up to 5000 chars). `201 {"data": {...note...}}`. Logged as `care_note_added` and fires
`CareNoteAdded` (incident notes raise alerts).

### `GET /alerts?unread=1`
The user's alerts (database notifications), newest first.
```json
{"data": [{"id": "9b1c...", "type": "scan", "title": "Alex Smith was scanned", "body": "...",
           "participant_id": 12, "url": "https://medixa.example/care/participants/12", "map_url": null,
           "read": false, "read_at": null, "created_at": "2026-11-30T09:12:00+00:00"}],
 "unread_count": 1, "links": {...}, "meta": {...}}
```

### `POST /alerts/{id}/read`, `POST /alerts/read-all`
Mark one / all as read. `404` for someone else's alert.

### `POST /push-subscriptions`
Registers a Web Push endpoint for this user (upsert by endpoint). Body = the browser's
`PushSubscription.toJSON()` plus optional fields:
```json
{"endpoint": "https://fcm.googleapis.com/fcm/send/...",
 "keys": {"p256dh": "BNc...", "auth": "tBH..."},
 "contentEncoding": "aes128gcm",
 "device_name": "Anna Pixel"}
```
`endpoint` must be `https://`. `contentEncoding` `aes128gcm` (default) or `aesgcm`.
`device_name` defaults to the token name. `201` created / `200` updated:
`{"data": {"id": 3, "device_name": "Anna Pixel", "content_encoding": "aes128gcm", "created_at": "..."}, "vapid_public_key": "B..."}`.
The VAPID public key (for `applicationServerKey`) is `MEDIXA_VAPID_PUBLIC_KEY`, also on the
`/care/app` page as `<meta name="medixa-vapid-key">`.

### `DELETE /push-subscriptions`
Body `{"endpoint": "..."}` -> `{"deleted": true|false}`.

### Website (session) twin
`POST` / `DELETE /care/push-subscriptions` take the same body with the session cookie and
`X-CSRF-TOKEN`. `public/js/medixa-push.js` wraps both:
```js
MedixaPush.supported();                       // boolean
await MedixaPush.enable();                    // website: session + CSRF
await MedixaPush.enable({mode: 'api', token}); // app: Bearer token
await MedixaPush.disable(opts);
```

### Push payload
`App\Services\Medixa\PushSender` sends `{"title": "...", "body": "...", "url": "https://...", "tag": "..."}`;
`public/medixa-sw.js` shows it and opens `url` on tap.

## Mobile web app (`/care/app`)

Installable PWA (manifest `public/medixa.webmanifest`, service worker `public/medixa-sw.js`,
script `public/js/medixa-app.js`). Signs in through this API, keeps the token in
`localStorage`, and offers: participant list + search, participant detail, care notes,
Scan (camera QR via `BarcodeDetector`, Web NFC via `NDEFReader` on Android Chrome, or a typed
code), Alerts and an "Enable notifications" button. iPhone: Web Push works only after "Add to
Home Screen" (iOS 16.4+); there is no Web NFC on iOS.

## Notes for native apps (iOS, watchOS, Android, Wear OS)

- Use this API as is: log in with `POST /auth/token` (show a code field on `two_factor_required`;
  send users to the website on `email_unverified` / `two_factor_setup_required`), store the
  token in the Keychain / Android Keystore, one `device_name` per device. A watch app can log in
  on its own (its own token) or receive a token from the paired phone app.
- QR codes and NFC tags hold the participant's scan URL: `https://<host>/m/{token}`; NFC tags
  add `?t=nfc` (an NDEF URI record). Read it (AVFoundation / Core NFC `NFCNDEFReaderSession`,
  ML Kit / Android `NfcAdapter`) and `POST /scan {"url": ...}`, then `GET /participants/{id}`.
  Never show data from the URL itself; the token is only a key.
- If the app is not installed, the same tag / QR opens the website (`/m/{token}`), which shows
  the participant to logged-in users with access, or the public emergency view.
- Alerts: poll `GET /alerts?unread=1`, or receive push. This API stores Web Push subscriptions
  (VAPID). Native APNs / FCM tokens are not stored yet; add a `platform` + token column and a
  sender when a native app ships (same `/push-subscriptions` route is the natural place).
- Respect `actions` per section; hide what the API does not return. Treat all data as health
  information: no caching to unencrypted storage, lock the app behind device biometrics.
