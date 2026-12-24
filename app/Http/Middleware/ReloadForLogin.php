<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Wechselt jemand innerhalb der Anwendung zu einer Seite der Anmeldung, lädt der Browser sie ganz neu. Sonst bliebe das
 * Script des EduKSX-Glossary neben Passwort und Schlüssel des zweiten Faktors aktiv.
 */
final class ReloadForLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        $from = ltrim((string) parse_url((string) $request->headers->get('referer'), PHP_URL_PATH), '/');
        // Schritte innerhalb der Anmeldung nicht: Dort läuft das Script nie, und Eingaben blieben sonst nicht stehen
        $isWithinLogin = $from === 'anmelden' || str_starts_with($from, 'anmelden/');
        if (config('staffing.glossary.enabled') && $request->isMethod('GET') && $request->header('X-Inertia') && $request->is('anmelden', 'anmelden/*') && ! $isWithinLogin) {
            $request->session()->reflash();

            return Inertia::location($request->fullUrl());
        }

        return $next($request);
    }
}
