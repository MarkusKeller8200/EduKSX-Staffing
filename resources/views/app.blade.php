<!DOCTYPE html>
<html lang="de-CH">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="EduKSX-Staffing – Personalplanung für Schulen.">
        <meta name="robots" content="{{ \EduKSX\Core\Http\SearchIndex::meta(request()) }}">
        <meta name="referrer" content="{{ request()->is('anmelden/passwort/*') ? 'no-referrer' : 'strict-origin-when-cross-origin' }}">
        @include('partials.app-head')
        {{-- Laufende Version für den Hinweis «Neue Version verfügbar» --}}
        @php($version = \App\Support\AppVersion::current())
        <meta name="staffing-version" content="{{ $version['version'] }}" data-stage="{{ $version['stage'] }}" data-build="{{ $version['build'] ?? '' }}">
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        {{-- Abkürzungen aus EduKSX-Glossary (config/staffing.php); nie auf den Seiten der Anmeldung --}}
        @if (config('staffing.glossary.enabled') && ! request()->is('anmelden', 'anmelden/*'))
            <script src="{{ config('staffing.glossary.src') }}" integrity="{{ config('staffing.glossary.integrity') }}" crossorigin="anonymous" referrerpolicy="no-referrer" async data-scope="[data-glossary]" data-names="true" data-first-only="true"></script>
        @endif
        <x-inertia::head>
            <title>{{ config('app.name') }}</title>
        </x-inertia::head>
    </head>
    <body class="bg-background font-sans text-foreground antialiased">
        <div id="neue-version"></div>
        <x-inertia::app />
    </body>
</html>
