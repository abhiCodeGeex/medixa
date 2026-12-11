# Mavira Health – how the client mockups are built

Source: the client's two mockups (desktop participant profile, mobile app profile), received 10 Dec 2026.
Decisions confirmed with the client contact:

1. The product is renamed **Mavira Health** – tagline **"Keeping Everyone Informed"**.
2. Access uses **roles** (Family, Carer, Doctor) instead of Level 1–4.
3. **PIN**: entering the participant's PIN on the scan page unlocks more than the public view.
4. **Send to**: emails a secure, expiring, read-only profile summary.

The mockup label "Proposed, not final" is a mockup marker and is not shown in the system.
Everything is built on the branch `feature/mavira-health`; `develop`/`main` keep the current Medixa system.

---

## 1. Brand

| Item | Value |
|---|---|
| Name | Mavira Health (short: Mavira) |
| Tagline | Keeping Everyone Informed |
| Logo | Existing cross-and-"i" mark, wordmark "Mavira" (dark blue) + "Health" (teal) |
| Service lines (desktop header) | NDIS Disability Support · Behavioural Health · Youth Support Services |
| Footer | Secure & Private · NDIS Focused · today's date |
| Domain shown in copy | mavira.com.au |
| Participant ID prefix | `MV-` |

Renamed everywhere: website, care app, admin panel, emails, ID cards, error pages, mobile app (name, icon wordmark, splash).
Internal code names (`medixa_*` tables, `config/medixa.php`, routes `medixa.*`) stay as they are – they are not visible to users.

---

## 2. People and access (roles)

### Roles a person can hold on a participant

| Role | Who | Sees | Can edit the profile |
|---|---|---|---|
| **Family** | Family members | Sections ticked **Family** | Only if **Edit Profile** is ticked for them |
| **Carer** | Support workers, carers | Sections ticked **Carer** | Only if **Edit Profile** is ticked |
| **Doctor** | GPs, nurses, clinicians | Sections ticked **Doctor** | Only if **Edit Profile** is ticked |
| **Manager** | Owner / provider coordinator | **Every** section, including hidden ones | Always; also manages access, PIN, IDs, Send to |

- The person who creates a participant is its owner and is always **Manager**. Nobody can change their own role or remove themselves; the owner always stays Manager; there is always at least one Manager.
- **Edit Profile** (tick per person) = may add, change and remove information in the sections that person can see, and update the photo.
- Care notes, incident reports and the document repository are for **all authorised users** ("Authenticated users only" in the mockup): every Family/Carer/Doctor/Manager can read them and add to them. A note, incident or document can be edited/removed by the person who added it, or by a Manager.
- Teams (organisations) keep working: a team member holds one role (+ Edit Profile) that applies to every participant of the organisation. When someone has both a direct role and a team role, the stronger one applies (Manager > Doctor > Carer > Family; Edit Profile if either has it).
- Existing data is converted: Level 1 → Family, Level 2 → Carer, Level 3 → Doctor with Edit Profile, Level 4 → Manager.
- Two-factor authentication is required for **Managers** and for anyone with **Edit Profile** (setting `MEDIXA_2FA_REQUIRED_FOR`).

### Section visibility (the tick boxes on every section)

Each section has, per participant:

| Control | Meaning |
|---|---|
| **Show** (toggle) | Off = the section is hidden from everyone except Managers |
| **Public** | Shown on the scan page to anyone (no login) |
| **Family / Carer / Doctor** | Shown to logged-in people with that role |

Defaults come from the admin **Participant template** (same tick boxes, for all participants); Managers change them per participant on the profile. Default ticks:

| Section | Public | Family | Carer | Doctor |
|---|:-:|:-:|:-:|:-:|
| Participant Details | – | ✓ | ✓ | ✓ |
| Communication Preferences | – | ✓ | ✓ | ✓ |
| Medications | ✓ | ✓ | ✓ | ✓ |
| Emergency Contacts | ✓ | ✓ | ✓ | ✓ |
| Allergies | ✓ | ✓ | ✓ | ✓ |
| Personal Care Requirements | – | ✓ | ✓ | ✓ |
| Diagnosis | – | – | ✓ | ✓ |
| Red Alerts | ✓ | ✓ | ✓ | ✓ |
| High Risk Health Conditions | ✓ | ✓ | ✓ | ✓ |

### PIN (PIN Settings button)

- A Manager can set, change or remove a 4–6 digit PIN per participant (stored hashed).
- Scan page without PIN: photo, first name, Red Alerts, High Risk Health Conditions and the sections ticked **Public**, plus the **Alert carers** button.
- "Enter PIN" on the scan page: the correct PIN additionally shows the sections ticked **Family** or **Carer**, for 30 minutes on that device. Doctor-only sections are never shown by PIN.
- 5 wrong attempts lock PIN entry for 15 minutes. Every PIN unlock and failure is in the audit log.

---

## 3. The participant profile

### Header (desktop and app)
- **Photo** with **Update Photo**; **Photo Expiry** date (default 2 years after upload, editable). An expired photo shows "Photo expired – please update".
- **Name**, **Participant ID** (`MV-` + 5 digits, e.g. MV-10482, unique, assigned automatically, searchable), **DOB** with age ("14 Mar 2007 (18 years)"), **Address**.
- **Red Alerts** box (red): the items of the Red Alerts section, e.g. "Risk of self-harm – follow safety plan".
- **High Risk Health Conditions** box (orange): the items of that section, e.g. "Epilepsy – risk of seizures".
- **QR code** with the participant's short link under it (the same short link as the ID card). The link is random, not the Participant ID, so nobody can guess other participants' links.

### Buttons
| Button | Who | Does |
|---|---|---|
| Edit Profile | Managers, Edit Profile | Edit name, DOB, address, photo, photo expiry |
| Print ID Card (Duplex) | Managers | Printable two-sided card: front photo/name/ID/QR, back emergency text; prints front and back on one sheet for duplex |
| Copy Participant Link | Everyone with access | Copies the short link |
| PIN Settings | Managers | Set / change / remove the PIN |
| Expand All / Collapse All | Everyone | Opens / closes all sections |
| Send to | Managers | See below |

### Sections (in this order)
Items marked *list* are repeatable rows; the app shows their count, e.g. "Medications (2)".

| Section | Fields |
|---|---|
| **Participant Details** | Preferred name, gender, phone, main language, interpreter needed, NDIS number, NDIS plan start/end, plan manager, support coordinator, Medicare number, GP name, GP phone, preferred hospital |
| **Communication Preferences** | Preferred contact method (phone / SMS / email / in person), how they communicate, communication aids, best times to contact |
| **Medications** *list* | Medicine, dose, when, given by, notes |
| **Emergency Contacts** *list* | Name, relationship, phone, other phone |
| **Allergies** *list* | Allergen, reaction, severity; plus "carries adrenaline auto-injector" |
| **Personal Care Requirements** | Personal care, mobility, eating & drinking / dietary, daily routines, equipment |
| **Diagnosis** | Clinical diagnoses, behavioural diagnoses, behaviour support, triggers, calming strategies |
| **Red Alerts** *list* | Alert, what to do |
| **High Risk Health Conditions** *list* | Condition, risk / plan; plus blood type, advance care directive |

Existing data is moved into these sections (old Personal + NDIS + Healthcare contacts → Participant Details; Daily support → Communication / Personal Care / Diagnosis; Medical conditions → Diagnosis / High Risk; Emergency information → Emergency Contacts / High Risk).

### Right-hand panels (desktop) / tabs (app)
- **Access & Permissions (Authorised Users)**: user email, Role (Family / Carer / Doctor / Manager), Edit Profile tick, remove. **+ Add Authorised User** = invite by email with role and Edit Profile (existing accounts get access at once; others get an email link).
- **Document Repository (Authenticated Users Only)**: document name, upload date, uploaded by, download, delete. Upload with a document name (PDF, image, Word; 20 MB max).
- **Care Notes (Authenticated Users Only)**: latest notes, **+ Add Note**, view all.
- **Incident Reports (Authenticated Users Only)**: date/time, reported by, what happened, action taken, photos (up to 5 images). **+ New Incident**. Each new incident alerts the participant's Managers and Family (as incident care notes did).
- **Send to**: recipient email, sections to include (default: the Public sections), optional message, link valid for 24 hours / 3 days / 7 days. The recipient gets an email with a secure link to a read-only summary; no account needed. Every send and every opening is in the audit log; a Manager can revoke a link.

### Left navigation (desktop profile)
Participant Profile, Profile Details, Red Alerts, High Risk Conditions, Communication, Medications, Emergency Contacts, Allergies, Personal Care, Diagnosis, Care Notes, Incident Reports, Documents, Access & Permissions, ID Card / Print – each jumps to its part of the page.

---

## 4. Website layout (care app)

- **Top bar**: logo, service lines, today's date, alerts bell with unread count, user menu.
- **Main menu**: Dashboard, Participants, Access & Permissions, Reports, Settings.
  - Team management moves under **Access & Permissions** (tab "Team").
  - Devices (all IDs) and Orders move to the user menu.
- **Participant search**: by name, Participant ID or number; **+ New Participant**.

## 5. Mobile app

- Top: menu, logo, alerts bell with badge, account.
- **Search participants**; opens the participant profile laid out like the mockup (header, Red Alerts, High Risk, Edit Profile, sections with counts, Care Notes / Incident Reports / Document Repository, **Send to**).
- Bottom bar: **Profile**, **Notes**, **Incident**, **Documents**, **More** (participants, scan QR/NFC, account, log out).
- In the app: update photo (camera or gallery), edit sections (if allowed), add care notes, create incidents with photos, upload/view documents, Send to (Managers).

## 6. Demo accounts (local only, password `password`)

| Email | Role |
|---|---|
| level1@yopmail.com | Family |
| level2@yopmail.com | Carer |
| level3@yopmail.com | Doctor with Edit Profile |
| level4@yopmail.com | Manager |
| admin@yopmail.com | Admin panel |

Demo login buttons are labelled Family, Carer, Doctor, Manager.
