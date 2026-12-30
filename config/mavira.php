<?php

/*
|--------------------------------------------------------------------------
| Mavira Health
|--------------------------------------------------------------------------
| Mavira Health is built on the ScanLink code base. Settings here switch the
| ScanLink-only parts off and hold the Mavira Health brand.
*/

return [

    // One-tap demo accounts on the care and admin login pages (testing only, never in production).
    'demo_logins' => (bool) env('MAVIRA_DEMO_LOGINS', false),

    'brand' => [
        'name' => env('APP_NAME', 'Mavira Health'),
        'tagline' => 'Keeping Everyone Informed',
        'logo' => '/images/mavira/logo.svg',
        'logo_white' => '/images/mavira/logo-white.svg',
        'icon' => '/images/mavira/icon.svg',
        // Brand board: deep blue, bright blue, teal, navy text.
        'primary' => '#0B52CC',
        'accent' => '#14B8C4',
        'navy' => '#183E55',
    ],

    // Care-app features switched off for now (code kept). Off = hidden from menus and the pages 404.
    //   orders      = ID card / wristband orders (/care/orders), also read by the admin panel.
    //   alerts_page = the Alerts page (/care/alerts: inbox, push on this device, alert preferences).
    //                 Scan / emergency alerts are still sent; they show under the bell (/care/notifications).
    'features' => [
        'orders' => (bool) env('MAVIRA_FEATURE_ORDERS', false),
        'alerts_page' => (bool) env('MAVIRA_FEATURE_ALERTS_PAGE', false),
    ],

    // Web address shown on pages, ID cards and the sample QR. Until there is a public domain it is
    // this app's own address (APP_URL); set MAVIRA_WEBSITE=https://... once there is one.
    'website' => rtrim((string) (env('MAVIRA_WEBSITE') ?: env('APP_URL', 'http://localhost:8100')), '/'),

    // Overview video on the home page (a YouTube / Vimeo / mp4 address). Empty = the section links to
    // "How it works" instead of showing a play button.
    'video_url' => env('MAVIRA_VIDEO_URL'),

    // Subscription plans on the public pricing page (display only: sign-up takes no payment yet).
    // Prices are AUD per participant per year.
    'plans' => [
        'essential' => [
            'name' => 'Essential',
            'price' => 199,
            'summary' => 'The important information, ready when it is needed.',
            'features' => ['Secure participant profile', 'QR identification card', 'Emergency information', 'Medical information', 'Role-based access'],
        ],
        'care-plus' => [
            'name' => 'Care Plus',
            'price' => 349,
            'summary' => 'For participants supported by a care team.',
            'includes' => 'Everything in Essential, plus',
            'features' => ['NFC wristband and QR card', 'Detailed support information', 'Provider-assisted onboarding', 'Care team collaboration'],
            'recommended' => true,
        ],
        'care-complete' => [
            'name' => 'Care Complete',
            'price' => 499,
            'summary' => 'More ways to be identified, and more help from us.',
            'includes' => 'Everything in Care Plus, plus',
            'features' => ['Additional identification products', 'Advanced support profiles', 'Assisted annual profile review', 'Priority support'],
        ],
    ],

    // ID products on the public site: [name, text, picture in /images/mavira/site, icon].
    'site_products' => [
        ['QR Wristband', 'Durable, comfortable and water-resistant wristband with a unique QR code.', 'qr-wristband', 'qr'],
        ['NFC Wristband', 'Tap to access participant information using a secure NFC chip.', 'nfc-wristband', 'nfc'],
        ['Wallet ID Card', 'Photo identification card with QR code for quick and secure access.', 'wallet-id-card', 'card'],
        ['Keyring', 'A convenient and durable keyring with a unique QR code.', 'keyring', 'key'],
        ['Medical Pendant', 'A stylish and durable wearable pendant with a unique QR code.', 'medical-pendant', 'shield'],
        ['QR Sticker', 'A versatile, high-visibility sticker for phones, equipment, assistive devices and personal items.', 'qr-sticker', 'sticker'],
    ],

    // Home page at "/": 'mavira' (holding page + login) or 'scanlink' (the inherited site).
    'home_page' => env('MAVIRA_HOME_PAGE', 'mavira'),

    // Inherited ScanLink client portal (/portal) and ScanLink marketing pages. Off = they redirect
    // to the Mavira Health care app / site. The admin panel (/admin) is not affected.
    'scanlink_site' => (bool) env('MAVIRA_SCANLINK_SITE', false),

    // Who must turn on two-factor before using the care app / API (comma list):
    //   owner = owner accounts, edit = users with "Edit Profile", user = every user. Empty = never
    //   required (still optional for everyone).
    'two_factor_required_for' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('MAVIRA_2FA_REQUIRED_FOR', 'owner,edit'))
    ))),

    /*
    | Profile templates (equipment_types.slag) a client may create. Every other
    | ScanLink template stays in the database and code but is hidden from menus,
    | the "Profile Type" picker and the create page. Empty or "*" = show all (ScanLink).
    */
    'enabled_templates' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('MAVIRA_ENABLED_TEMPLATES', 'asset'))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Care app (/care) — owners, users, roles and patient sections
    |--------------------------------------------------------------------------
    | docs/owners-patients-spec.md: Admin > Owners > Users; owners own patients. A user has one
    | role (below) and "Edit Profile"; they see the sections ticked for their role on the patients
    | their owner assigned to them.
    */

    'roles' => [
        'family' => 'Family',
        'carer' => 'Carer',
        'doctor' => 'Doctor',
    ],

    // Public emergency view on scan for people who are not logged in (e.g. paramedics).
    // Shows only sections that are shown and ticked "Public". Off = nothing public.
    'public_emergency_view' => (bool) env('MAVIRA_PUBLIC_EMERGENCY_VIEW', true),

    /*
    | Sections of every patient, in this order (admin: Mavira Health > Patient template can reorder them
    | and change the default ticks; owners change the ticks per patient).
    |
    | 'visibility' = default ticks: show (off = hidden from all users; the owner still sees it),
    | public (scan page, no login), family / carer / doctor (logged-in users with that role).
    | 'fields' = plain fields (one value per section). 'items' = entries (a list), stored in the
    | section's encrypted data as data['items'] = [[field => value, ..., '_id', '_created_at', ...], ...]
    | (SectionEntries adds the '_' keys: id, created / updated time and who added it).
    | Field types: text, textarea, date, select (with 'options'), boolean, phone, email, files.
    */
    'sections' => [
        'details' => [
            'label' => 'Patient Details',
            'description' => 'Core patient information',
            'visibility' => ['show' => true, 'public' => false, 'family' => true, 'carer' => true, 'doctor' => true],
            'fields' => [
                ['name' => 'preferred_name', 'label' => 'Preferred name', 'type' => 'text'],
                ['name' => 'gender', 'label' => 'Gender', 'type' => 'select', 'options' => ['Female', 'Male', 'Non-binary', 'Prefer not to say']],
                ['name' => 'phone', 'label' => 'Phone', 'type' => 'phone'],
                ['name' => 'address', 'label' => 'Address', 'type' => 'textarea'],
                ['name' => 'language', 'label' => 'Main language', 'type' => 'text'],
                ['name' => 'interpreter_needed', 'label' => 'Interpreter needed', 'type' => 'boolean'],
                ['name' => 'ndis_number', 'label' => 'NDIS number', 'type' => 'text'],
                ['name' => 'medicare_number', 'label' => 'Medicare number', 'type' => 'text'],
                ['name' => 'gp_name', 'label' => 'GP name', 'type' => 'text'],
                ['name' => 'gp_phone', 'label' => 'GP phone', 'type' => 'phone'],
                ['name' => 'preferred_hospital', 'label' => 'Preferred hospital', 'type' => 'text'],
                // Until a document repository exists, documents (care plans, letters, scripts) live here.
                ['name' => 'documents', 'label' => 'Documents', 'type' => 'files'],
            ],
        ],
        'communication' => [
            'label' => 'Communication Preferences',
            'description' => 'Preferred contact method and details',
            'visibility' => ['show' => true, 'public' => false, 'family' => true, 'carer' => true, 'doctor' => true],
            'fields' => [],
            'items' => [
                'label' => 'Preference',
                'fields' => [
                    ['name' => 'contact_method', 'label' => 'Preferred contact method', 'type' => 'select', 'options' => ['Phone', 'SMS', 'Email', 'In person']],
                    ['name' => 'how_they_communicate', 'label' => 'How they communicate', 'type' => 'textarea'],
                    ['name' => 'communication_aids', 'label' => 'Communication aids', 'type' => 'textarea'],
                    ['name' => 'best_times', 'label' => 'Best times to contact', 'type' => 'text'],
                ],
            ],
        ],
        'medications' => [
            'label' => 'Medications',
            'description' => 'Current medications and details',
            'visibility' => ['show' => true, 'public' => false, 'family' => true, 'carer' => true, 'doctor' => true],
            'fields' => [],
            'items' => [
                'label' => 'Medication',
                'fields' => [
                    ['name' => 'medicine', 'label' => 'Medicine', 'type' => 'text', 'required' => true],
                    ['name' => 'dose', 'label' => 'Dose', 'type' => 'text'],
                    ['name' => 'when', 'label' => 'When', 'type' => 'text'],
                    ['name' => 'given_by', 'label' => 'Given by', 'type' => 'select', 'options' => ['Self', 'Family / carer', 'Support worker', 'Nurse']],
                    ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
                ],
            ],
        ],
        'emergency_contacts' => [
            'label' => 'Emergency Contacts',
            'description' => 'Key contacts in an emergency',
            'visibility' => ['show' => true, 'public' => false, 'family' => true, 'carer' => true, 'doctor' => true],
            'fields' => [],
            'items' => [
                'label' => 'Contact',
                'fields' => [
                    ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true],
                    ['name' => 'relationship', 'label' => 'Relationship', 'type' => 'text'],
                    ['name' => 'phone', 'label' => 'Phone', 'type' => 'phone'],
                    ['name' => 'other_phone', 'label' => 'Other phone', 'type' => 'phone'],
                ],
            ],
        ],
        'allergies' => [
            'label' => 'Allergies',
            'description' => 'Known allergies and reactions',
            'visibility' => ['show' => true, 'public' => false, 'family' => true, 'carer' => true, 'doctor' => true],
            'fields' => [
                ['name' => 'adrenaline_autoinjector', 'label' => 'Carries adrenaline auto-injector', 'type' => 'boolean'],
            ],
            'items' => [
                'label' => 'Allergy',
                'fields' => [
                    ['name' => 'allergen', 'label' => 'Allergen', 'type' => 'text', 'required' => true],
                    ['name' => 'reaction', 'label' => 'Reaction', 'type' => 'textarea'],
                    ['name' => 'severity', 'label' => 'Severity', 'type' => 'select', 'options' => ['Mild', 'Moderate', 'Severe', 'Anaphylaxis']],
                ],
            ],
        ],
        'personal_care' => [
            'label' => 'Personal Care Requirements',
            'description' => 'Daily support, care and participation needs',
            'visibility' => ['show' => true, 'public' => false, 'family' => true, 'carer' => true, 'doctor' => true],
            'fields' => [],
            'items' => [
                'label' => 'Requirement',
                'fields' => [
                    ['name' => 'personal_care', 'label' => 'Personal care', 'type' => 'textarea'],
                    ['name' => 'mobility', 'label' => 'Mobility', 'type' => 'textarea'],
                    ['name' => 'eating_drinking', 'label' => 'Eating & drinking', 'type' => 'textarea'],
                    ['name' => 'daily_routines', 'label' => 'Daily routines', 'type' => 'textarea'],
                    ['name' => 'equipment', 'label' => 'Equipment', 'type' => 'textarea'],
                ],
            ],
        ],
        'diagnosis' => [
            'label' => 'Diagnosis',
            'description' => 'Clinical and behavioural diagnoses',
            'visibility' => ['show' => true, 'public' => false, 'family' => true, 'carer' => true, 'doctor' => true],
            'fields' => [],
            'items' => [
                'label' => 'Diagnosis',
                'fields' => [
                    ['name' => 'clinical_diagnoses', 'label' => 'Clinical diagnoses', 'type' => 'textarea'],
                    ['name' => 'behavioural_diagnoses', 'label' => 'Behavioural diagnoses', 'type' => 'textarea'],
                    ['name' => 'behaviour_support', 'label' => 'Behaviour support', 'type' => 'textarea'],
                    ['name' => 'triggers', 'label' => 'Triggers', 'type' => 'textarea'],
                    ['name' => 'calming_strategies', 'label' => 'Calming strategies', 'type' => 'textarea'],
                ],
            ],
        ],
        'red_alerts' => [
            'label' => 'Red Alerts',
            'description' => 'Critical alerts and safety information',
            'visibility' => ['show' => true, 'public' => false, 'family' => true, 'carer' => true, 'doctor' => true],
            'fields' => [],
            'items' => [
                'label' => 'Alert',
                'fields' => [
                    ['name' => 'alert', 'label' => 'Alert', 'type' => 'text', 'required' => true],
                    ['name' => 'what_to_do', 'label' => 'What to do', 'type' => 'textarea'],
                ],
            ],
        ],
        'high_risk' => [
            'label' => 'High Risk Health Conditions',
            'description' => 'Conditions requiring specific attention',
            'visibility' => ['show' => true, 'public' => false, 'family' => true, 'carer' => true, 'doctor' => true],
            'fields' => [
                ['name' => 'blood_type', 'label' => 'Blood type', 'type' => 'select', 'options' => ['Unknown', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']],
                ['name' => 'advance_care_directive', 'label' => 'Advance care directive', 'type' => 'boolean'],
            ],
            'items' => [
                'label' => 'Condition',
                'fields' => [
                    ['name' => 'condition', 'label' => 'Condition', 'type' => 'text', 'required' => true],
                    ['name' => 'risk_plan', 'label' => 'Risk / plan', 'type' => 'textarea'],
                ],
            ],
        ],
    ],

    'id_types' => [
        'qr' => 'QR ID card',
        'nfc' => 'NFC wristband',
        'qr_nfc' => 'QR + NFC',
    ],

    'statuses' => [
        'active' => 'Active',
        'needs_attention' => 'Needs attention',
        'inactive' => 'Inactive',
    ],

    /*
    |--------------------------------------------------------------------------
    | ID products (orders). ASSUMPTION: prices in AUD cents, GST-inclusive.
    |--------------------------------------------------------------------------
    */
    'currency' => 'AUD',
    'gst_rate' => 0.10, // GST included in the prices below (1/11 of the total)
    'shipping_cents' => 995,
    'free_shipping_from_cents' => 10000,
    'products' => [
        'qr_card' => ['name' => 'Mavira Health QR ID card', 'description' => 'Printed PVC card with the patient QR code.', 'price_cents' => 1500, 'id_type' => 'qr'],
        'nfc_wristband' => ['name' => 'Mavira Health NFC wristband', 'description' => 'Silicone wristband with an NFC tag and printed QR code.', 'price_cents' => 2900, 'id_type' => 'qr_nfc'],
        'qr_nfc_bundle' => ['name' => 'ID card + NFC wristband', 'description' => 'One QR ID card and one NFC wristband.', 'price_cents' => 3900, 'id_type' => 'qr_nfc'],
    ],

    // Stripe (test or live). Empty secret = orders are placed as "pay by invoice".
    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Alerts + push (mobile app, watch-ready). VAPID keys: see .env.docker.example.
    |--------------------------------------------------------------------------
    */
    'push' => [
        'public_key' => env('MAVIRA_VAPID_PUBLIC_KEY'),
        'private_key' => env('MAVIRA_VAPID_PRIVATE_KEY'),
        'subject' => env('MAVIRA_VAPID_SUBJECT', 'mailto:noreply@mavira.local'),
    ],
    // Firebase Cloud Messaging for native phone / watch apps: path to the service-account JSON.
    'fcm' => [
        'credentials' => env('MAVIRA_FCM_CREDENTIALS'),
    ],
    // Care note categories that raise an "incident" alert.
    'alert_note_categories' => ['incident'],
    // One public "alert carers" per scan token per this many minutes.
    'public_alert_cooldown_minutes' => 5,

];
