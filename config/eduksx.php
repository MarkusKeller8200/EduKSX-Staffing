<?php

/*
| Konfiguration von eduksx/core (Vorlage: vendor/eduksx/core/config/eduksx.php). Core ergänzt nur fehlende Abschnitte
| der obersten Ebene; ein hier genannter Abschnitt ist deshalb vollständig.
*/
return [
    // Modulschlüssel aus dem Modulregister, nie ändern
    'module' => 'staffing',

    // leer = Datei VERSION
    'version' => env('EDUKSX_VERSION'),

    'manifest' => [
        'name' => 'EduKSX-Staffing',
        'operation_mode' => 'isolated',
        'standards' => ['db' => '1.6', 'api' => '1.4'],
        'api_versions' => ['v1'],
        'scopes_offered' => [],
        'scopes_required' => [],
        'roles' => [],
        'events_emitted' => ['staffing.release.created', 'staffing.release.employed', 'staffing.release.changed'],
        'events_consumed' => [],
        // Personaldossier und Grund eines Ausfalls: besondere Personendaten
        'classification' => 'confidential',
        'data_license' => null,
        'urls' => [
            'openapi' => '/openapi/staffing-v1.json',
            'security_contact' => 'https://github.com/MarkusKeller8200/EduKSX-Staffing/security',
        ],
        'ui' => null,
    ],

    'access' => require __DIR__.'/access/roles.php',

    'health' => [
        'checks' => ['database', 'migrations', 'queue', 'storage'],
        'critical' => ['database', 'migrations'],
    ],

    'routes' => ['manifest' => true, 'health' => true, 'metrics' => true],

    'history' => ['table' => 'data_changes'],

    'problem_base_url' => env('EDUKSX_PROBLEM_BASE_URL', 'https://docs.eduksx.ch/problems'),

    'api_paths' => ['api/*'],

    // Feldnamen, deren Werte in Protokollen immer maskiert werden
    'logging' => [
        'mask_keys' => ['email', 'name', 'label', 'remark', 'reason', 'decision_note', 'note', 'short_name', 'birth_on', 'preparation', 'result', 'title', 'document_uri', 'code', 'password', 'token', 'token_hash', 'secret', 'setup_link', 'installation_id'],
        'package' => [
            'public_key' => env('EDUKSX_SUPPORT_PUBLIC_KEY'),
            'sources' => null,
            'directory' => null,
            'max_days' => 31,
            'max_bytes' => 20 * 1024 * 1024,
            'retention_days' => 30,
        ],
    ],

    'security_log' => [
        'table' => 'security_events',
        'retention_days' => 365,
        'retention' => ['roles' => 1825, 'approvals' => 1825, 'sensitive' => 1825, 'emergency' => 1825, 'holds' => 365],
        'categories' => [
            'account.' => 'roles',
            'dossier.' => 'sensitive',   // jede Einsicht in Gespräche und Personaldossier
            'release.' => 'approvals',
            'export.' => 'sensitive',
        ],
        'end_actions' => [],
        'max_days' => 3650,
        'denied_window_minutes' => 60,
        'allowed_window_minutes' => 60,
    ],

    // Nur der Hinweis bei Änderungen am Konto (app/Mail), ohne Protokoll der Empfänger
    'mail_log' => ['enabled' => false, 'table' => 'mail_log', 'retention_days' => 90, 'namespaces' => [], 'kinds' => []],

    'schedule' => true,

    'auth' => [
        'local' => (bool) env('EDUKSX_AUTH_LOCAL', true),
        // kurze Sitzung (30 Minuten Leerlauf) überall, wo Dossier, Ausfälle oder Konten sichtbar sind
        'admin_paths' => ['personal', 'personal/*', 'admin', 'admin/*'],
        'login_path' => '/anmelden',
        'password_blocklist' => env('EDUKSX_PASSWORD_BLOCKLIST'),
        'step_up_minutes' => 10,
        // rp_id leer = Host von APP_URL. Ändert er sich, gelten eingerichtete Passkeys nicht mehr
        'passkeys' => ['rp_id' => env('EDUKSX_PASSKEYS_RP_ID'), 'rp_name' => 'EduKSX-Staffing', 'origins' => []],
    ],

    'rate_limit' => ['api' => (int) env('EDUKSX_RATE_LIMIT_API', 120)],

    // nur die öffentlichen Pflichtseiten und nur in Produktion
    'search_index' => [
        'enabled' => true,
        'public_paths' => ['/hilfe', '/datenschutz', '/rechtliches', '/impressum', '/ki', '/versionen', '/entwickler'],
        'asset_paths' => ['/build/'],
        'setting' => null,
    ],

    'security_headers' => [
        'frame_src' => ["'none'"],
        'hsts' => 'max-age=31536000; includeSubDomains',
    ],

    // nur gleiche Herkunft (API-Standard C6)
    'cors' => [
        'paths' => ['api/*'],
        'allowed_methods' => ['GET', 'HEAD', 'OPTIONS'],
        'allowed_origins' => [],
        'allowed_origins_patterns' => [],
        'allowed_headers' => ['Accept', 'Accept-Language', 'Content-Type', 'If-None-Match', 'X-Request-Id'],
        'exposed_headers' => ['ETag', 'EduKSX-Release', 'Retry-After', 'X-Request-Id'],
        'max_age' => 86400,
        'supports_credentials' => false,
    ],
];
