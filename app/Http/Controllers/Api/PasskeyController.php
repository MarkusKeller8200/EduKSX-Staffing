<?php

namespace App\Http\Controllers\Api;

use App\Auth\PasskeyMessages;
use App\Auth\SecondFactor;
use App\Http\Controllers\Controller;
use App\Models\User;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Eigene Passkeys (KONZEPT-ANMELDUNG §3a). Ein Passkey kommt immer zur Authenticator-App hinzu, so bleibt ein zweiter
 * Weg, wenn das Gerät fehlt. Einrichten und Entfernen verlangen eine frische Bestätigung.
 */
class PasskeyController extends Controller
{
    private const MAX = 10;

    public function options(Request $request): JsonResponse
    {
        $user = $this->owner();

        return $this->json(Passkeys::registrationOptions($request, $user->id, (string) $user->email));
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->owner();
        $data = $request->validate(['passkey' => ['required', 'string', 'max:20000'], 'label' => ['required', 'string', 'max:'.Passkeys::LABEL_MAX]]);
        if (Passkeys::count($user->id) >= self::MAX) {
            throw new ProblemException(409, 'too_many_passkeys', 'Mehr als '.self::MAX.' Passkeys sind nicht möglich. Bitte zuerst einen entfernen.');
        }

        return $this->json(PasskeyMessages::attempt(fn (): array => Passkeys::register($request, $user->id, (string) $data['passkey'], (string) $data['label'])), 201);
    }

    public function destroy(string $id): JsonResponse
    {
        $user = $this->owner();
        PasskeyMessages::attempt(fn () => Passkeys::remove($user->id, $id, $user->needsTwoFactor(), $user->hasTwoFactor()));

        return $this->noContent();
    }

    /** Aufgabe für eine frische Bestätigung mit Passkey statt Code. */
    public function stepUpOptions(Request $request): JsonResponse
    {
        $user = $this->me();
        if (Passkeys::count($user->id) === 0) {
            throw new ProblemException(409, 'no_passkey', 'Für dieses Konto ist kein Passkey eingerichtet.');
        }

        return $this->json(Passkeys::stepUpOptions($request, $user));
    }

    public function stepUp(Request $request): JsonResponse
    {
        $data = $request->validate(['passkey' => ['required', 'string', 'max:20000']]);
        $user = $this->me();
        PasskeyMessages::attempt(fn () => Passkeys::confirmStepUp($request, $user, (string) $data['passkey']));
        SecondFactor::confirm($request, $user, isPasskey: true);

        return $this->noContent();
    }

    private function owner(): User
    {
        $user = $this->me();
        if (! $user->hasTwoFactor()) {
            throw new ProblemException(409, 'two_factor_required', 'Bitte zuerst den zweiten Faktor mit einer Authenticator-App einrichten.');
        }

        return $user;
    }
}
