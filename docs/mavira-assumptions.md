# Mavira Health – how each requirement was built, and the decisions made

Where the requirement was open, we made a decision and built it. Each decision is a setting or a
small change. Most settings live in `config/mavira.php`; template-wide settings are in the admin
panel under **Mavira Health › Template settings** (the patient template). The owners / users / patients
model below was confirmed with the client on 11 Dec 2026 (`docs/owners-patients-spec.md`).

## The requirement, point by point

| Requirement | How it is built |
|---|---|
| Separate site using the ScanLink files | Mavira Health is a copy of the ScanLink code base. The care app is at `/care`, the public site at `/`, the admin panel at `/admin`. The old ScanLink portal and marketing pages are switched off (`MAVIRA_SCANLINK_SITE=false`) and redirect to Mavira Health. With that switch off the admin panel shows only Mavira Health: a Mavira Health home with live counts and the Mavira Health menus (Owners, Patients, Template settings, Access log, Orders). ScanLink's clients, resellers, code and label orders, pricing and email log are not registered. |
| Only one template available | One patient template. ScanLink's other profile templates are hidden (`MAVIRA_ENABLED_TEMPLATES`). |
| New template with the information provided | 9 sections, in this order: Patient Details, Communication Preferences, Medications, Emergency Contacts, Allergies, Personal Care Requirements, Diagnosis, Red Alerts, High Risk Health Conditions. Medications, Emergency Contacts, Allergies, Red Alerts and High Risk Health Conditions are lists (repeatable rows). Fields are defined in `config/mavira.php` (`sections`). Care notes are a separate feature, not a section. Older data (NDIS plan, Healthcare contacts, Medical conditions, Emergency information, Daily support, Documents) was moved into these sections; document files stay downloadable under Patient Details. |
| Accounts | **Admin > Owners > Users**, and owners own **patients**. An owner (provider or coordinator) is created by the admin (Owners → New owner, email to set the password) or signs up at `/care/register`. Only an owner creates patients and users. A user belongs to one owner only and comes in only through that owner's email invite (no public sign-up for users). The owner record holds the business name, ABN and phone: an organisation is an owner. |
| Each section's permissions | Users have a **role**: **Family**, **Carer** or **Doctor**, the same on every patient assigned to them, plus an **Edit Profile** tick. Each section has **Show** and ticks **Public / Family / Carer / Doctor**. Default for every section: Show on, Public off, Family / Carer / Doctor on. A user sees the sections ticked for their role; with Edit Profile they may add, change and remove data in those sections and update the photo; without it they only view. The owner sees and edits everything. Defaults for all patients are set in admin (Template settings); the owner changes the ticks per patient. |
| Show/hide toggle per section | **Show** off hides a section from all users; the owner still sees it, marked "Hidden". |
| From the main profile, add permissions for new users | The owner's **Users** page: create a user with name, email, role, Edit Profile and patients (multi-select); the user gets an email invite (14 days; resend or cancel). On a patient the owner selects which of their users can open it (the same data seen from the other side), with "+ New user" from there. Removing a user takes away all their access; their past notes stay, signed with their name. |
| ID card or NFC wristband | Each patient gets a QR code, a printable ID card and an NFC link. The owner can deactivate an ID or replace a lost one. NFC tags can be written from the browser (Android Chrome). Cards and wristbands can be ordered and paid for with Stripe, or by invoice when no Stripe keys are set. |
| Long term: mobile app | A REST API with token login (`docs/api.md`), an installable mobile web app at `/care/app` and a Flutter app (`mobile-app/`). They log in, show the patients the account can open, scan QR codes with the camera, read NFC tags, add care notes and show alerts. |
| Long term: watch app with alerts | Alerts are sent in-app, by email and by Web Push for scans, public views, the "Alert carers" button and incident notes. A native watch app needs Xcode or Android Studio and is not built here, but it can use the same API, NFC link and push alerts. |

## Decisions

| # | Topic | Decision | Where to change |
|---|---|---|---|
| 1 | Roles | Family, Carer, Doctor (per user, not per patient), plus Edit Profile | `roles` |
| 2 | Managing a patient | Only the patient's owner manages users, section ticks, IDs and the audit log. A patient always belongs to exactly one owner. | – |
| 3 | Edit Profile | Add / change / remove data in the sections the user's role can see, and update the photo. Care notes: every assigned user may read and add; edit / delete by the author or the owner. | `SectionPermissions` |
| 4 | One owner per user | The same email cannot be a user of two owners, and an owner email cannot also be a user. | – |
| 5 | Public view | Anyone who scans without logging in sees only the sections that are shown and ticked Public (none by default), plus the photo | `public_emergency_view`, Template settings |
| 6 | Alert carers | The public scan page has an "Alert carers" button with an optional message and location. It is rate-limited. | `public_alert_cooldown_minutes` |
| 7 | Who gets alerts by default | The owner and Family users get emergency and incident alerts by email and push. Scan alerts are opt-in. Anyone can change their own choices on the Alerts page. | Alerts page |
| 8 | Two-factor | Optional for everyone, **required for owners and for users with Edit Profile** | `MAVIRA_2FA_REQUIRED_FOR` (default `owner,edit`) |
| 9 | Accounts | Owners and users have their own login at `/care`, with email confirmation and password reset. Invitations last 14 days. | – |
| 10 | Conversion of older data | Each patient's owner became an Owner account. Everyone else with access became a user of that owner: Level 4 or 3 → Doctor + Edit Profile; Level 2 → Carer; Level 1 → Family. Team (organisation) members became users of the organisation's owner with the same mapping. A user with access under two owners was attached to the owner they had most patients with; the other grants were dropped and listed in the migration output. | Migration |
| 11 | NFC | The tag holds the scan link plus `?t=nfc`. NTAG213/215 tags. "Replace ID" stops the old card from working. | Devices page |
| 12 | Prices (AUD, GST included) | QR card $15, NFC wristband $29, card + wristband $39. Shipping $9.95, free from $100. | `products`, `shipping_cents` |
| 13 | Payment | Stripe Checkout when keys are set; otherwise "pay by invoice" | `.env`: `STRIPE_*` |
| 14 | Care note categories | general, health, incident, medication, behaviour. "incident" raises an alert. | `alert_note_categories` |
| 15 | Privacy and terms | The pages are drafts. **A lawyer must review them before launch.** | Site pages |
| 16 | Hosting | Data stored in Australia (AWS Sydney) is recommended for health data | Deployment |
| 17 | Wording | Everything a person reads says Patient / Patients. Care-app URLs are `/care/patients/...` with permanent redirects from `/care/patients/...`; scan links `/m/{token}` are unchanged. Internal names (`mavira_patients`, `Patient`, `mavira.patients.*`) stay. | – |
