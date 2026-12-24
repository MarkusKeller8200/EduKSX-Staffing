<?php

namespace App\Http\Controllers\Pages;

use App\Http\Controllers\Controller;
use App\Support\AppVersion;
use App\Support\InstanceSettings;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Inertia\Inertia;
use Inertia\Response;

/** Pflichtseiten der Plattform (KONZEPT-MODULVORLAGE W1–W8), ohne Anmeldung lesbar und ohne Personendaten. */
class PublicPages extends Controller
{
    public function help(): Response
    {
        return Inertia::render('info/hilfe');
    }

    /** Gesetzestexte für die Verweise der Prüfregeln (STF-F-24, ST-L11), später aus EduKSX-Codex. */
    public function laws(): Response
    {
        return Inertia::render('info/gesetze', ['laws' => array_map(
            fn (string $act): mixed => json_decode((string) file_get_contents(resource_path("recht/{$act}.json")), true, 512, JSON_THROW_ON_ERROR),
            ['lpg', 'lpvo', 'vvo'],
        )]);
    }

    public function privacy(): Response
    {
        return Inertia::render('info/datenschutz', [
            'imprint' => InstanceSettings::imprint(),
            'retention' => array_map(intval(...), (array) config('staffing.retention')),
            'glossary' => (bool) config('staffing.glossary.enabled'),
        ]);
    }

    public function legal(): Response
    {
        return Inertia::render('info/rechtliches');
    }

    public function imprint(): Response
    {
        return Inertia::render('info/impressum', ['imprint' => InstanceSettings::imprint()]);
    }

    public function ai(): Response
    {
        return Inertia::render('info/ki');
    }

    public function versions(): Response
    {
        return Inertia::render('info/versionen', ['current' => AppVersion::current()]);
    }

    public function developers(): Response
    {
        return Inertia::render('info/entwickler');
    }

    /** API-Beschreibung mit Scalar (API-Standard D4), ohne Telemetrie und ohne fremde Schriften. */
    public function api(ViewFactory $views): View
    {
        return $views->make('api-docs');
    }

    public function sitemap(): Response
    {
        return Inertia::render('info/sitemap');
    }
}
