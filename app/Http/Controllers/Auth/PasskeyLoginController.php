<?php

namespace App\Http\Controllers\Auth;

use App\Auth\PasskeyMessages;
use App\Auth\SecondFactor;
use App\Http\Controllers\Controller;
use App\Models\User;
use EduKSX\Core\Auth\Passkeys;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Anmelden mit Passkey (KONZEPT-ANMELDUNG §3a, AN13): ohne Passwort, zählt als beide Faktoren. */
class PasskeyLoginController extends Controller
{
    public function options(Request $request): JsonResponse
    {
        return $this->json(Passkeys::loginOptions($request));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['passkey' => ['required', 'string', 'max:20000']]);
        $id = PasskeyMessages::attempt(fn (): string => Passkeys::login($request, (string) $data['passkey'], fn (string $id): bool => User::query()->find($id)?->isActive() === true));
        SecondFactor::signInWithPasskey($request, User::query()->findOrFail($id));

        return redirect()->intended('/uebersicht');
    }
}
