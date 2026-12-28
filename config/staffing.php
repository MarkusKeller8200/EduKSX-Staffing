<?php

/*
| Einstellungen des Moduls staffing. Kantonale Vorgaben stehen je Schuljahr in der Datenbank (planning_parameters); hier
| stehen nur technische Grenzen und Fristen.
*/
return [
    // Organisation der Instanz (KONZEPT-MANDANTEN V1: eine Schulgemeinde, eine Instanz)
    'organization_id' => env('EDUKSX_ORGANIZATION_ID', '01937a00-0000-7000-8000-000000000001'),
    'organization_name' => env('STAFFING_ORGANIZATION_NAME', 'Schulgemeinde Musterhausen'),

    'timezone' => env('STAFFING_TIMEZONE', 'Europe/Zurich'),

    'accounts' => [
        'setup_link_hours' => 72,
    ],

    // Fristen (STF-P-06, G-04; ZU PRÜFEN mit Archivgesetz und Personalrecht). Löschung: php artisan staffing:loeschfristen
    'retention' => [
        'backup_days' => 30,                    // Sicherungen vor dem Start des Containers (nur SQLite)
        'trash_days' => (int) env('STAFFING_RETENTION_TRASH_DAYS', 90),
        'plan_years' => (int) env('STAFFING_RETENTION_PLAN_YEARS', 10),
        'survey_years' => (int) env('STAFFING_RETENTION_SURVEY_YEARS', 2),
        'absence_years' => (int) env('STAFFING_RETENTION_ABSENCE_YEARS', 5),
        'dossier_years' => (int) env('STAFFING_RETENTION_DOSSIER_YEARS', 10),
        'outbox_days' => 30,
    ],

    // Fristen als Termine in EduKSX-Planner (STF-F-22): Adresse und Token eines Servicekontos mit «planner:deadlines.write»
    'planner' => [
        'url' => env('PLANNER_URL'),
        'token' => env('PLANNER_TOKEN'),
    ],

    /*
    | Abkürzungen aus EduKSX-Glossary (ST-L10, STF-NF-09): feste Version mit Prüfsumme (SRI). Das Script sucht nur im
    | Browser und nur in Erklärungen (data-glossary), nie in Tabellen und Eingaben; es sendet keine Inhalte und setzt keine
    | Cookies. Das Glossary sieht dabei die IP-Adresse und die Adresse der Instanz ohne Pfad. In Produktion darum erst
    | nach der Datenschutzprüfung einschalten. Neue Version: Version und Prüfsumme aus <origin>/embed/manifest.json.
    */
    'glossary' => (function (): array {
        $allowed = ['https://glossary.eduksx.ch', 'https://glossary-dev.markussx.ch'];
        $origin = in_array(env('GLOSSARY_EMBED_ORIGIN'), $allowed, true) ? (string) env('GLOSSARY_EMBED_ORIGIN') : $allowed[0];

        return [
            'enabled' => (bool) env('GLOSSARY_EMBED_ENABLED', ! in_array(env('APP_ENV', 'production'), ['production', 'prod'], true)),
            'src' => $origin.'/embed/v1.2.0/glossary.js',
            'integrity' => 'sha384-+BFraXYpissGXjzERt00dEHzNCvbIooq/fAAEK7I9ayr1AAlz/VlDM2qRN3XG+lJ',
        ];
    })(),

    'footer' => [
        'repository' => 'https://github.com/MarkusKeller8200/EduKSX-Staffing',
        'issues' => env('STAFFING_ISSUES_URL', 'https://github.com/MarkusKeller8200/EduKSX-Staffing/issues'),
        // Übersichtsseite des Repositorys und Sponsorseite (KONZEPT-MODULVORLAGE W11, W12); leer blendet den Link aus
        'pages' => env('STAFFING_PAGES_URL', 'https://markuskeller8200.github.io/EduKSX-Staffing/'),
        'sponsor' => env('STAFFING_SPONSOR_URL', 'https://ko-fi.com/markussxch'),
        'build' => env('STAFFING_BUILD'),
    ],

    'version' => [
        'stage' => env('APP_STUFE', 'dev'),
        'dev' => env('APP_VERSION'),
    ],

    // Erfundene Testdaten und Hinweis auf jeder Seite; in Produktion immer aus
    'demo' => (bool) env('STAFFING_DEMO', false) && ! in_array(env('APP_ENV', 'production'), ['production', 'prod'], true),
];
