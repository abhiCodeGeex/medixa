<?php

/*
|--------------------------------------------------------------------------
| Medixa
|--------------------------------------------------------------------------
| Medixa is built on the ScanLink code base. Settings here switch the
| ScanLink-only parts off and hold the Medixa brand.
*/

return [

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
        1 => 'Family / carer',
        2 => 'Support worker',
        3 => 'Healthcare professional',
        4 => 'Provider / coordinator',
    ],

    // Level that may invite users, change levels, toggle sections and edit permissions.
    'manage_level' => 4,

    // Permission values a section can grant a level.
    'permissions' => ['none', 'view', 'edit'],

    // Client's example row (Allergies): L1 view, L2 view, L3 edit, L4 edit. Used for every
    // section unless the section sets its own 'default_permissions'.
    'default_permissions' => [1 => 'view', 2 => 'view', 3 => 'edit', 4 => 'edit'],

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
            'default_permissions' => [1 => 'view', 2 => 'edit', 3 => 'edit', 4 => 'edit'],
            'fields' => [],
        ],
    ],

    'id_types' => [
        'qr' => 'QR ID card',
        'nfc' => 'NFC wristband',
        'qr_nfc' => 'QR + NFC',
        'bracelet' => 'Bracelet',
    ],

    'statuses' => [
        'active' => 'Active',
        'needs_attention' => 'Needs attention',
        'inactive' => 'Inactive',
    ],

];
