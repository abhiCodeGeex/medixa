# Medixa – how each requirement was built, and the decisions made

Where the requirement was open, we made a decision and built it. Each decision is a setting or a
small change. Most settings live in `config/medixa.php`; template-wide settings are in the admin
panel under **Medixa › Participant template**.

## The requirement, point by point

| Requirement | How it is built |
|---|---|
| Separate site using the ScanLink files | Medixa is a copy of the ScanLink code base. The care app is at `/care`, the public site at `/`, the admin panel at `/admin`. The old ScanLink portal and marketing pages are switched off (`MEDIXA_SCANLINK_SITE=false`) and redirect to Medixa. With that switch off the admin panel shows only Medixa: a Medixa home with live counts and the Medixa menus. ScanLink's clients, resellers, code and label orders, pricing and email log are not registered. |
| Only one template available | One participant template. ScanLink's other profile templates are hidden (`MEDIXA_ENABLED_TEMPLATES`). |
| New template with the information provided | Sections: Personal details, Emergency information, Allergies, Medications, Medical conditions, Healthcare contacts, NDIS plan, Daily support & communication, Documents, Care notes. Fields are defined in `config/medixa.php`. Admins can switch sections on or off and reorder them. |
| Each section's permissions; levels 1–4; create, edit, view, delete | Each section gives each level any of **view, create, edit, delete**. Defaults follow the Allergies example: L1 view; L2 view; L3 view, create, edit; L4 all four. Care notes: L2 can also create. Set for the whole template in admin, and per participant by its managers. |
| Show/hide toggle per section | Admins can turn a section off in the template, which hides it for everyone. Managers can hide a section on one participant, where it stays visible (greyed) only to managers. |
| From the main profile, add permissions for new users | **Organisations (Team page).** A provider account owner, or any level-4 member, invites staff once with a level, and that level applies to every participant of the organisation. Family or outside clinicians can still be invited to a single participant. Admins can do the same from the admin panel: **Invite by email** on a participant's access list or an organisation's members, for people who have no account yet. |
| ID card or NFC wristband | Each participant gets a QR code, a printable ID card and an NFC link. Managers can deactivate an ID or replace a lost one. NFC tags can be written from the browser (Android Chrome). Cards and wristbands can be ordered and paid for with Stripe, or by invoice when no Stripe keys are set. |
| Long term: mobile app | A REST API with token login (`docs/api.md`) and an installable mobile web app at `/care/app`. It logs in, shows the participants the user can see, scans QR codes with the camera, reads NFC tags, adds care notes and shows alerts. |
| Long term: watch app with alerts | Alerts are sent in-app, by email and by Web Push for scans, emergency views, the "Alert carers" button and incident notes. A native watch app needs Xcode or Android Studio and is not built here, but it can use the same API, NFC link and push alerts. |

## Decisions

| # | Topic | Decision | Where to change |
|---|---|---|---|
| 1 | Level names | 1 Family / carer, 2 Support worker, 3 Healthcare professional, 4 Provider / coordinator | `levels` |
| 2 | Managers | Level 4 manages access, section settings and IDs. The person who creates a participant gets level 4. | `manage_level` |
| 3 | Meaning of the actions | **view**: see the section. **create**: fill an empty section, add files, add care notes. **edit**: change existing data or notes. **delete**: clear the section, remove files, delete notes. A write action always includes view. | `SectionPermissions` |
| 4 | Effective level | The higher of a direct grant on the participant and the user's level in the participant's organisation | `SectionPermissions::levelFor` |
| 5 | Emergency view | Anyone who scans without logging in sees only Emergency information, Allergies, Medications and the photo, and only if those sections are switched on | `public_emergency_view`, `sections.*.emergency` |
| 6 | Alert carers | The public emergency page has an "Alert carers" button with an optional message and location. It is rate-limited. | `public_alert_cooldown_minutes` |
| 7 | Who gets alerts by default | Managers and family get emergency and incident alerts by email and push. Scan alerts are opt-in. Anyone can change their own choices on the Alerts page. | Alerts page |
| 8 | Two-factor | Optional for everyone, **required for levels 3–4** | `MEDIXA_2FA_REQUIRED_FROM_LEVEL` |
| 9 | Accounts | Care users have their own login at `/care`, with email confirmation and password reset. Invitations last 14 days. | – |
| 10 | NFC | The tag holds the scan link plus `?t=nfc`. NTAG213/215 tags. "Replace ID" stops the old card from working. | Devices page |
| 11 | Prices (AUD, GST included) | QR card $15, NFC wristband $29, card + wristband $39. Shipping $9.95, free from $100. | `products`, `shipping_cents` |
| 12 | Payment | Stripe Checkout when keys are set; otherwise "pay by invoice" | `.env`: `STRIPE_*` |
| 13 | Care note categories | general, health, incident, medication, behaviour. "incident" raises an alert. | `alert_note_categories` |
| 14 | Privacy and terms | The pages are drafts. **A lawyer must review them before launch.** | Site pages |
| 15 | Hosting | Data stored in Australia (AWS Sydney) is recommended for health data | Deployment |
