# Medixa – assumptions to confirm with the client

Phase 1 was built with these assumptions. Each one is a setting or a small change. Most live in
`config/medixa.php`.

| # | Topic | What we assumed | Where to change |
|---|---|---|---|
| 1 | Level names | 1 Family / carer, 2 Support worker, 3 Healthcare professional, 4 Provider / coordinator | `levels` |
| 2 | Who manages | Level 4 can invite people, change levels, show/hide sections and edit permissions. The person who creates a participant becomes level 4. | `manage_level` |
| 3 | Default permissions | Every section uses the client's Allergies row: L1 view, L2 view, L3 edit, L4 edit. Care notes: L1 view, L2–L4 edit, so support workers can write notes. Managers can override any section per participant. | `default_permissions`, `sections.*.default_permissions` |
| 4 | Sections and fields | Personal details, Emergency information, Allergies, Medications, Medical conditions, Healthcare contacts, NDIS plan, Daily support & communication, Documents, Care notes. Based on common NDIS participant profiles and "About me" documents. | `sections` |
| 5 | Emergency view | Anyone who scans the card **without logging in** sees only Emergency information, Allergies and Medications, and only when those sections are switched on. The full profile needs a login. | `public_emergency_view`, `sections.*.emergency` |
| 6 | Hidden sections | A hidden section disappears for everyone except level-4 managers, who still see it greyed out so they can switch it back on. | `SectionPermissions` |
| 7 | NFC | The NFC tag stores the same link as the QR code, plus `?t=nfc`, so taps and scans can be told apart in reports. Recommended tags: NTAG213/215. | Devices page |
| 8 | Lost card | "Replace ID" issues a new link, and the old card stops working at once. "Deactivate" turns a card off without replacing it. | Devices page |
| 9 | Accounts | Care users (family, workers, nurses) have their own Medixa login at `/care`. They don't need a ScanLink portal account. Invitations expire after 14 days. | `AuthController`, `Invitation` |
| 10 | Care note categories | general, health, incident, medication, behaviour | Care notes |
| 11 | Privacy / terms | Draft text based on the Australian Privacy Act. **A lawyer must review it before launch.** | Site pages |
| 12 | Hosting | Data stored in Australia (AWS Sydney) is recommended, not yet set up. | Deployment |
| 13 | Payments | None in Phase 1. ScanLink's code purchasing is still in the code base but hidden. | – |

Not in Phase 1: mobile app, watch app and alerts. The data model (levels per participant) already
supports the mobile app's "show the participants I have permission for".
