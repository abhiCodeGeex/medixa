# Owners, users and patients – spec (develop branch)

Confirmed with the client contact on 11 Dec 2026. Applies to the current system on `develop` (brand stays
Medixa; the separate Mavira Health redesign lives on `feature/mavira-health` and is not part of this).

## 1. Hierarchy

**Admin > Owners > Users**, and owners own **Patients**.

| Account | Created by | Can do |
|---|---|---|
| **Admin** | (existing) | Admin panel: sees and manages all owners, users and patients |
| **Owner** | The admin (admin panel → Owners → New owner, sends an email to set the password) **or** self sign-up on the website (`/care/register` = "Create an owner account") | Creates and manages **their own** patients and **their own** users; sees and edits everything of their patients |
| **User** | Only an owner (email invite) | Sees the patients the owner assigned to them, with their role's sections |

- A user belongs to **one owner only**. The same email cannot be a user of two owners, and an owner email cannot also be a user.
- There is no public sign-up for users; users only come in through an owner's invite.

## 2. Users and roles

A user has (set by their owner):

| Field | Values |
|---|---|
| Name, email | – |
| **Role** | **Family**, **Carer**, **Doctor** |
| **Edit Profile** | tick: may add/change/remove information in the sections their role can see, and update the photo |
| **Patients** | multi-select: the owner's patients this user can open |

- Owner creates a user: name, email, role, Edit Profile, patients (multi-select). The user gets an email
  invite to set their password (link valid 14 days; owner can resend or cancel). The user can already be
  assigned patients while the invite is pending.
- Owner can later change a user's role, Edit Profile, assigned patients, or remove the user (removing takes
  away all their access; their past notes stay, signed with their name).
- Role is **per user** (the same role on every patient assigned to them).

## 3. Patients

- Only owners create patients. While creating (or editing) a patient, the owner selects **multiple users**
  who can access it (multi-select of the owner's users, showing name, email, role).
- The two directions are the same data: assigning patients on a user = assigning users on a patient.
- A patient always belongs to exactly one owner.

## 4. What each role sees (section tick boxes – client screenshot)

Every patient has these sections, in this order, each with **Show** (toggle) and ticks **Public / Family / Carer / Doctor**:

| # | Section | Description line | Default Public | Family | Carer | Doctor |
|---|---|---|:-:|:-:|:-:|:-:|
| 1 | Patient Details | Core patient information | – | ✓ | ✓ | ✓ |
| 2 | Communication Preferences | Preferred contact method and details | – | ✓ | ✓ | ✓ |
| 3 | Medications | Current medications and details | – | ✓ | ✓ | ✓ |
| 4 | Emergency Contacts | Key contacts in an emergency | – | ✓ | ✓ | ✓ |
| 5 | Allergies | Known allergies and reactions | – | ✓ | ✓ | ✓ |
| 6 | Personal Care Requirements | Daily support, care and participation needs | – | ✓ | ✓ | ✓ |
| 7 | Diagnosis | Clinical and behavioural diagnoses | – | ✓ | ✓ | ✓ |
| 8 | Red Alerts | Critical alerts and safety information | – | ✓ | ✓ | ✓ |
| 9 | High Risk Health Conditions | Conditions requiring specific attention | – | ✓ | ✓ | ✓ |

(Defaults = the client screenshot: Show on, Public off, Family/Carer/Doctor on. The admin can change the
defaults for all patients in the admin panel → Patient template; the owner changes them per patient on the
patient page.)

Rules:
- **Show off** → the section is hidden from all users (the owner still sees it, marked "Hidden").
- **Public** → shown on the public scan page (QR / wristband) to anyone, no login.
- **Family / Carer / Doctor** → shown to logged-in users with that role (who are assigned the patient).
- Users with **Edit Profile** can edit the sections they can see; others only view. The owner can view and edit all.
- **Care notes** (existing feature): all assigned users can read and add; edit/delete by the author or the owner.

Section fields (list = repeatable rows):

| Section | Fields |
|---|---|
| Patient Details | Preferred name, gender, phone, address, main language, interpreter needed, NDIS number, Medicare number, GP name, GP phone, preferred hospital |
| Communication Preferences | Preferred contact method (phone / SMS / email / in person), how they communicate, communication aids, best times to contact |
| Medications (list) | Medicine, dose, when, given by, notes |
| Emergency Contacts (list) | Name, relationship, phone, other phone |
| Allergies (list) | Allergen, reaction, severity; plus "carries adrenaline auto-injector" (yes/no) |
| Personal Care Requirements | Personal care, mobility, eating & drinking, daily routines, equipment |
| Diagnosis | Clinical diagnoses, behavioural diagnoses, behaviour support, triggers, calming strategies |
| Red Alerts (list) | Alert, what to do |
| High Risk Health Conditions (list) | Condition, risk / plan; plus blood type, advance care directive (yes/no) |

Existing section data is moved into these sections (best effort); old sections NDIS plan, Healthcare contacts,
Medical conditions, Emergency information, Daily support, Documents are merged into the ones above
(Documents files stay downloadable under Patient Details until a document repository exists).

## 5. Wording: Participants → Patients

Everything a person reads says **Patient / Patients** instead of Participant(s): website, care app, admin
panel, emails, public scan page, error messages, the mobile app, docs. Care-app URLs change from
`/care/participants/...` to `/care/patients/...` with permanent redirects from the old URLs (old QR/short
links keep working: they use `/m/{token}`, unchanged). Internal code names (tables `medixa_participants`,
models `Participant`, route names `medixa.participants.*`) stay as they are.

## 6. What this replaces

- Level 1–4 → roles Family / Carer / Doctor (+ Edit Profile) on users; owners instead of Level 4.
- Teams / organisations → the owner's users (an organisation = an owner). The Team page becomes **Users**
  (owner's user list with create / edit / remove / resend invite). Per-patient "Invite someone" is replaced
  by assigning the owner's users (and "+ New user" from there).
- Existing data conversion: each patient's owner (`owner_user_id`) becomes an Owner account. Everyone else
  with access becomes a **user of that owner**: Level 4 or 3 → Doctor + Edit Profile; Level 2 → Carer;
  Level 1 → Family. Team (organisation) members become users of the organisation's owner with the same mapping. A user with grants under two owners is
  attached to the owner they have most patients with; other grants are dropped and listed in the migration output.
- Two-factor is required for owners and for users with Edit Profile (setting `MEDIXA_2FA_REQUIRED_FOR`, default `owner,edit`).

## 6b. Admin panel menu (confirmed 11 Dec)

The Medixa group in the admin panel, in this order:

1. **Owners** – each owner is the organisation: the owner record holds the business name, ABN and phone
   (no separate Organisations menu). Opening an owner shows and manages **their users** (name, email,
   role, Edit Profile, patients; invite / resend / remove) and **their patients**. There is no separate
   "Care users" menu.
2. **Patients**
3. **Template settings** (the patient template: Show / Public / Family / Carer / Doctor ticks, sort order)
4. **Access log**
5. **Orders**

## 6c. Access & Permissions panel – role is per USER (confirmed 11 Dec, final)

- **Role (Family / Carer / Doctor) and Edit Profile belong to the user**, one setting for all their patients
  (as in §2). Patients have no roles; a patient is a profile with sections. Assigning patients to a user (or
  users to a patient) is only a list – no role per patient.
- **Access & Permissions (Authorised Users) panel** on the patient page (owner only; layout as the client
  mockup): one row per user assigned to this patient – **User (email)**, **Role** dropdown, **Edit Profile**
  tick, **Actions: remove** (removes this patient from the user, not the user). Changing Role or Edit Profile
  in a row changes **that user's** role/Edit Profile (for all their patients); the panel says so under the
  table. **+ Add Authorised User**: pick one of the owner's users not yet assigned, or invite a new user by
  email (name, email, role, Edit Profile → becomes a user of this owner, assigned to this patient).
- Admin panel: Owner → Users = role + Edit Profile + patients (multi-select, no per-patient role); Patient edit
  = users multi-select (showing each user's role); no role per patient anywhere.

## 7. Demo accounts (password `password`)

| Email | Account |
|---|---|
| admin@yopmail.com | Admin |
| level4@yopmail.com | Owner (Sarah Mitchell, owns the 4 demo patients) |
| level3@yopmail.com | User – Doctor + Edit Profile, all 4 patients |
| level2@yopmail.com | User – Carer, all 4 patients |
| level1@yopmail.com | User – Family, Alex Smith only |

Demo login buttons: Owner, Doctor, Carer, Family (and Admin on the admin login).

## 8. API v1 contract (for the mobile app)

Same auth as today. Changes:
- `GET /me` → `{"user": {id, name, email, email_verified, two_factor_enabled, account: "owner"|"user", role: "family"|"carer"|"doctor"|null, role_label, can_edit}, "patients": <count>, "owner": {id, name} | null}`
- `GET /patients?q=` (and `/participants` kept as an alias) → list items:
  `{id, name, first_name, last_name, initials, status, status_label, id_type, id_type_label, id_active, role, role_label, can_edit, last_accessed_at, photo_url}`
- `GET /patients/{id}` → list fields + `date_of_birth, is_owner, web_url, sections: [{key, label, description, list: bool, can_edit: bool, fields: [{name,label,type,value,display}], items: [{...per item fields as {name,label,type,value,display} }], count}]`, plus `red_alerts: [string]`, `high_risk: [string]` (one line per item, for the header boxes). Only sections the user may see are returned (owner: all, hidden ones with `hidden: true`).
- `GET/POST /patients/{id}/care-notes`, `POST /scan`, alerts, devices: unchanged except `participant` keys are also returned as `patient` (both present).
