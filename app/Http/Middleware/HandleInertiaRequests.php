<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Models\User;
use App\Support\AppVersion;
use Closure;
use EduKSX\Core\Access\Abilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** Seiten mit Anmeldung nie zwischenspeichern, damit «Zurück» nach dem Abmelden nichts zeigt. */
    public function handle(Request $request, Closure $next): Response
    {
        $isSignedIn = $request->user() !== null;
        $response = parent::handle($request, $next);
        if ($isSignedIn) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();
        $user = $user instanceof User ? $user : null;

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => $user !== null ? fn (): array => [
                'user' => ['id' => $user->id, 'name' => $user->name],
                'can' => collect(array_keys(Abilities::all()))->mapWithKeys(fn (string $ability): array => [$ability => Gate::forUser($user)->allows($ability)])->all(),
            ] : null,
            'flash' => ['status' => $request->hasSession() ? $request->session()->get('status') : null],
            'footer' => fn (): array => $this->footer(),
            'demo' => (bool) config('staffing.demo'),
            'shell' => $user !== null ? fn (): array => $this->shell($user) : null,
        ];
    }

    /** @return array<string, mixed> */
    private function footer(): array
    {
        $current = AppVersion::current();
        $repository = rtrim((string) config('staffing.footer.repository'), '/');
        // Quellcode der laufenden Version (AGPL-3.0 §13)
        $ref = AppVersion::build() ?? 'v'.AppVersion::release();
        $issues = trim((string) config('staffing.footer.issues'));

        return [
            'version' => $current['version'],
            'stage' => $current['stage'],
            'build' => $current['stage'] === 'stabil' ? null : $current['build'],
            'versionHref' => '/versionen',
            'helpHref' => '/hilfe',
            'privacyHref' => '/datenschutz',
            'legalHref' => '/rechtliches',
            'sourceUrl' => $repository.'/tree/'.$ref,
            'issuesUrl' => $issues !== '' ? $issues : null,
            'links' => [
                ['label' => 'Impressum', 'href' => '/impressum'],
                ['label' => 'KI', 'href' => '/ki'],
                ['label' => 'Entwickler', 'href' => '/entwickler'],
                ['label' => 'API', 'href' => '/api/docs'],
                ['label' => 'Daten: nicht freigegeben', 'href' => '/rechtliches#daten'],
                ...self::external('Projektseite', config('staffing.footer.pages')),
                ...self::external('Ko-fi', config('staffing.footer.sponsor')),
            ],
        ];
    }

    /** @return list<array{label: string, href: string, external: bool}> */
    private static function external(string $label, mixed $url): array
    {
        return is_string($url) && str_starts_with($url, 'https://') ? [['label' => $label, 'href' => $url, 'external' => true]] : [];
    }

    /** @return array{organization: string, roleLabel: string} */
    private function shell(User $user): array
    {
        return [
            'organization' => (string) Organization::query()->whereKey($user->organization_id)->value('name'),
            'roleLabel' => $user->role->label(),
        ];
    }
}
