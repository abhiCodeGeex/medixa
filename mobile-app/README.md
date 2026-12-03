# Medixa mobile app (Flutter)

The Medixa care app for Android and iPhone. It is a client of the Medixa API (`/api/v1`, see
`../docs/api.md`) and lives in its own folder, separate from the Laravel website.

## What it does

| Tab | What the user can do |
|---|---|
| **People** | The participants they have a level on (direct or through their team), with search. Opening one shows only the sections their level may view; Level 3–4 get "Edit on the website". |
| **Care notes** (from a profile) | Read notes, and add one when their level allows (Level 2+ by default). Incident notes alert family and managers. |
| **Scan** | Scan a participant's QR code with the camera, tap their NFC wristband, or type the code. Works with the short links on cards and wristbands. |
| **Alerts** | Emergency views, "Alert carers", incident notes; mark read; open the location in Maps. Checked every minute until push (Firebase) is connected. |
| **Account** | Name, levels, team; links to account, two-factor and alert settings on the website; log out. |

Login supports two-factor. Accounts that must confirm their email or set up two-factor are sent
to the website. The login token is kept in the phone's secure storage (Keystore / Keychain).

## Run it

Needs the Flutter SDK (`C:\src\flutter`) and Android Studio's SDK. From this folder:

```powershell
C:\src\flutter\bin\flutter.bat pub get
C:\src\flutter\bin\flutter.bat run --dart-define=MEDIXA_SERVER=https://<medixa-address>
```

`MEDIXA_SERVER` is the Medixa website address (the Cloudflare tunnel address while testing:
run `docker\tunnel\start-tunnel.ps1` in the project root, it prints it). It can also be changed on
the login screen (Server). Demo logins: `level1@yopmail.com` … `level4@yopmail.com`, password
`password` (Level 3–4 need two-factor set up on the website first).

## Checks

```powershell
C:\src\flutter\bin\flutter.bat analyze
C:\src\flutter\bin\flutter.bat test
```

## Still to do before the stores

- Push notifications: add Firebase (`firebase_messaging`), register the phone with
  `POST /api/v1/devices` (`fcm_token`, `platform`), and set `MEDIXA_FCM_CREDENTIALS` on the server.
- iPhone: build on a Mac with Xcode; add the NFC capability (Core NFC "NDEF" entitlement) and signing.
- App icon, splash screen, store listings and privacy forms.
