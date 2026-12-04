<?php

/*
|--------------------------------------------------------------------------
| Medixa
|--------------------------------------------------------------------------
| Medixa is built on the ScanLink code base. Settings here switch the
| ScanLink-only parts off and hold the Medixa brand.
*/

return [

    // One-tap demo accounts on the care and admin login pages (testing only, never in production).
    'demo_logins' => (bool) env('MEDIXA_DEMO_LOGINS', false),

    'brand' => [
        'name' => env('APP_NAME', 'Medixa'),
        'tagline' => 'Trusted Information. Healthier Lives.',
        'logo' => '/images/medixa/logo.svg',
        'logo_white' => '/images/medixa/logo-white.svg',
        'icon' => '/images/medixa/icon.svg',
        // Brand board: deep blue, bright blue, teal, navy text.
        'primary' => '#0B52CC',
        'accent' => '#14B8C4',
        'navy' => '#183E55',
    ],

    // Home page at "/": 'medixa' (holding page + login) or 'scanlink' (the inherited site).
    'home_page' => env('MEDIXA_HOME_PAGE', 'medixa'),

    // Inherited ScanLink client portal (/portal) and ScanLink marketing pages. Off = they redirect
    // to the Medixa care app / site. The admin panel (/admin) is not affected.
    'scanlink_site' => (bool) env('MEDIXA_SCANLINK_SITE', false),

    // Users holding this level or higher on any participant must turn on two-factor before using
    // the care app. 0 = never required (still optional for everyone). ASSUMPTION: levels 3-4.
    'two_factor_required_from_level' => (int) env('MEDIXA_2FA_REQUIRED_FROM_LEVEL', 3),

    /*
    | Profile templates (equipment_types.slag) a client may create. Every other
    | ScanLink template stays in the database and code but is hidden from menus,
    | the "Profile Type" picker and the create page. Empty or "*" = show all (ScanLink).
    */
    'enabled_templates' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('MEDIXA_ENABLED_TEMPLATES', 'asset'))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Care app (/care) — participant template, levels and permissions
    |--------------------------------------------------------------------------
    | ASSUMPTIONS until the client confirms (see docs/medixa-assumptions.md):
    | level names, the section list and fields, and the default permission matrix.
    */

    // Access levels a user can hold on a participant. Level 4 can also manage access.
    'levels' => [
        1 => 'Level 1',
        2 => 'Level 2',
        3 => 'Level 3',
        4 => 'Level 4',
    ],

    // Level that may invite users, change levels, toggle sections and edit permissions.
    'manage_level' => 4,

    // Actions a section can grant a level (any combination; none = no access to the section):
    //   view   - see the section
    //   create - fill an empty section, add files, add care notes
    //   edit   - change existing values / care notes
    //   delete - clear the section, remove files, delete care notes
    'actions' => ['view', 'create', 'edit', 'delete'],

    // Client's example row (Allergies: L1 view, L2 view, L3 edit, L4 edit) mapped to the four
    // actions. Used for every section unless the section sets 'default_permissions', and
    // overridable template-wide in admin (Medixa > Template) and per participant by managers.
    'default_permissions' => [
        1 => ['view'],
        2 => ['view'],
        3 => ['view', 'create', 'edit'],
        4 => ['view', 'create', 'edit', 'delete'],
    ],

    // Public emergency view on scan for people who are not logged in (e.g. paramedics).
    // Shows only sections flagged 'emergency' => true and only when the section is visible.
    'public_emergency_view' => (bool) env('MEDIXA_PUBLIC_EMERGENCY_VIEW', true),

    // Field types: text, textarea, date, select (with 'options'), boolean, phone, email, files.
    'sections' => [
        'personal' => [
            'label' => 'Personal details',
            'emergency' => false,
            'fields' => [
                ['name' => 'preferred_name', 'label' => 'Preferred name', 'type' => 'text'],
                ['name' => 'gender', 'label' => 'Gender', 'type' => 'select', 'options' => ['Female', 'Male', 'Non-binary', 'Prefer not to say']],
                ['name' => 'address', 'label' => 'Address', 'type' => 'textarea'],
                ['name' => 'phone', 'label' => 'Phone', 'type' => 'phone'],
                ['name' => 'language', 'label' => 'Main language', 'type' => 'text'],
                ['name' => 'interpreter_needed', 'label' => 'Interpreter needed', 'type' => 'boolean'],
            ],
        ],
        'emergency' => [
            'label' => 'Emergency information',
            'emergency' => true,
            'fields' => [
                ['name' => 'contact_name', 'label' => 'Emergency contact', 'type' => 'text', 'required' => true],
                ['name' => 'contact_relationship', 'label' => 'Relationship', 'type' => 'text'],
                ['name' => 'contact_phone', 'label' => 'Contact phone', 'type' => 'phone', 'required' => true],
                ['name' => 'blood_type', 'label' => 'Blood type', 'type' => 'select', 'options' => ['Unknown', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']],
                ['name' => 'advance_care_directive', 'label' => 'Advance care directive in place', 'type' => 'boolean'],
                ['name' => 'notes', 'label' => 'Emergency notes', 'type' => 'textarea'],
            ],
        ],
        'allergies' => [
            'label' => 'Allergies',
            'emergency' => true,
            'fields' => [
                ['name' => 'allergies', 'label' => 'Allergies', 'type' => 'textarea'],
                ['name' => 'severity', 'label' => 'Most severe reaction', 'type' => 'select', 'options' => ['Mild', 'Moderate', 'Severe', 'Anaphylaxis']],
                ['name' => 'reaction', 'label' => 'Reaction and treatment', 'type' => 'textarea'],
                ['name' => 'adrenaline_autoinjector', 'label' => 'Carries adrenaline auto-injector', 'type' => 'boolean'],
            ],
        ],
        'medications' => [
            'label' => 'Medications',
            'emergency' => true,
            'fields' => [
                ['name' => 'current', 'label' => 'Current medications and dose', 'type' => 'textarea'],
                ['name' => 'schedule', 'label' => 'Schedule', 'type' => 'textarea'],
                ['name' => 'administered_by', 'label' => 'Administered by', 'type' => 'select', 'options' => ['Self', 'Family / carer', 'Support worker', 'Nurse']],
                ['name' => 'pharmacy', 'label' => 'Pharmacy', 'type' => 'text'],
            ],
        ],
        'medical' => [
            'label' => 'Medical conditions',
            'emergency' => false,
            'fields' => [
                ['name' => 'conditions', 'label' => 'Conditions / diagnosis', 'type' => 'textarea'],
                ['name' => 'seizure_plan', 'label' => 'Seizure / health management plan', 'type' => 'textarea'],
                ['name' => 'mobility', 'label' => 'Mobility', 'type' => 'select', 'options' => ['Independent', 'Walking aid', 'Wheelchair', 'Hoist / full assistance']],
                ['name' => 'dietary', 'label' => 'Dietary / swallowing requirements', 'type' => 'textarea'],
            ],
        ],
        'healthcare_contacts' => [
            'label' => 'Healthcare contacts',
            'emergency' => false,
            'fields' => [
                ['name' => 'gp_name', 'label' => 'GP name', 'type' => 'text'],
                ['name' => 'gp_phone', 'label' => 'GP phone', 'type' => 'phone'],
                ['name' => 'specialists', 'label' => 'Specialists', 'type' => 'textarea'],
                ['name' => 'preferred_hospital', 'label' => 'Preferred hospital', 'type' => 'text'],
                ['name' => 'medicare_number', 'label' => 'Medicare number', 'type' => 'text'],
            ],
        ],
        'ndis' => [
            'label' => 'NDIS plan',
            'emergency' => false,
            'fields' => [
                ['name' => 'ndis_number', 'label' => 'NDIS number', 'type' => 'text'],
                ['name' => 'plan_start', 'label' => 'Plan start', 'type' => 'date'],
                ['name' => 'plan_end', 'label' => 'Plan end', 'type' => 'date'],
                ['name' => 'plan_manager', 'label' => 'Plan manager', 'type' => 'text'],
                ['name' => 'support_coordinator', 'label' => 'Support coordinator', 'type' => 'text'],
                ['name' => 'goals', 'label' => 'Goals', 'type' => 'textarea'],
            ],
        ],
        'support_needs' => [
            'label' => 'Daily support & communication',
            'emergency' => false,
            'fields' => [
                ['name' => 'communication', 'label' => 'How I communicate', 'type' => 'textarea'],
                ['name' => 'personal_care', 'label' => 'Personal care needs', 'type' => 'textarea'],
                ['name' => 'behaviour_support', 'label' => 'Behaviour support plan', 'type' => 'textarea'],
                ['name' => 'triggers', 'label' => 'Things that upset me', 'type' => 'textarea'],
                ['name' => 'calming', 'label' => 'What helps me feel calm', 'type' => 'textarea'],
                ['name' => 'routines', 'label' => 'Routines', 'type' => 'textarea'],
            ],
        ],
        'documents' => [
            'label' => 'Documents',
            'emergency' => false,
            'fields' => [
                ['name' => 'files', 'label' => 'Documents (care plans, letters, scripts)', 'type' => 'files'],
            ],
        ],
        // Care notes are records (medixa_care_notes), not form fields. The section exists so it
        // gets the same show/hide toggle and permission row as every other section.
        'care_notes' => [
            'label' => 'Care notes',
            'emergency' => false,
            'records' => true,
            'default_permissions' => [1 => ['view'], 2 => ['view', 'create'], 3 => ['view', 'create', 'edit'], 4 => ['view', 'create', 'edit', 'delete']],
            'fields' => [],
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
        'qr_card' => ['name' => 'Medixa QR ID card', 'description' => 'Printed PVC card with the participant QR code.', 'price_cents' => 1500, 'id_type' => 'qr'],
        'nfc_wristband' => ['name' => 'Medixa NFC wristband', 'description' => 'Silicone wristband with an NFC tag and printed QR code.', 'price_cents' => 2900, 'id_type' => 'qr_nfc'],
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
        'public_key' => env('MEDIXA_VAPID_PUBLIC_KEY'),
        'private_key' => env('MEDIXA_VAPID_PRIVATE_KEY'),
        'subject' => env('MEDIXA_VAPID_SUBJECT', 'mailto:noreply@medixa.local'),
    ],
    // Firebase Cloud Messaging for native phone / watch apps: path to the service-account JSON.
    'fcm' => [
        'credentials' => env('MEDIXA_FCM_CREDENTIALS'),
    ],
    // Care note categories that raise an "incident" alert.
    'alert_note_categories' => ['incident'],
    // One public "alert carers" per scan token per this many minutes.
    'public_alert_cooldown_minutes' => 5,

];
