<?php

namespace App\Http\Controllers\Auth;

use App\Auth\SetupLink;
use App\Http\Controllers\Controller;
use App\Models\User;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Auth\PasswordRules;
use EduKSX\Core\Data\Actor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Passwort setzen über den Einrichtungslink der Administration bzw. ändern unter «Konto». */
class PasswordController extends Controller
{
    public function show(Request $request, string $user): Response
    {
        $account = SetupLink::account($request, $user);

        return Inertia::render('auth/passwort', ['account' => $account->email, 'action' => $request->fullUrl(), 'minimum' => $this->minimum($account)]);
    }

    public function store(Request $request, string $user): RedirectResponse
    {
        $account = SetupLink::account($request, $user);
        $this->change($account, $request->validate(['password' => ['required', 'string', 'confirmed', PasswordRules::rule($account->needsTwoFactor())]])['password']);

        // Der Link ist auch der Weg zurück nach einem fremden Zugriff: Fremde Passkeys dürfen ihn nicht überleben
        $removed = Passkeys::forgetAccount($account->id);
        if ($removed > 0) {
            LocalLogin::log('passkey.removed', $account->organization_id, new Actor('user', $account->id), ['count' => $removed, 'step' => 'password_link']);
        }

        return redirect()->route('login')->with('status', 'Passwort gesetzt. Bitte melden Sie sich an.');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->me();
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:'.PasswordRules::MAX],
            'password' => ['required', 'string', 'confirmed', PasswordRules::rule($user->hasTwoFactor())],
        ]);
        if (! Hash::check((string) $data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Das bisherige Passwort stimmt nicht.']);
        }
        $this->change($user, $data['password'], $request->session()->getId());

        return back()->with('status', 'Passwort geändert. Andere Sitzungen sind abgemeldet. Bitte prüfen Sie auch, ob Sie alle Passkeys kennen.');
    }

    /** Ein neues Passwort beendet alle anderen Sitzungen. */
    private function change(User $user, string $password, ?string $keepSession = null): void
    {
        $user->update(['password' => $password]);
        DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)->when($keepSession, fn ($query) => $query->where('id', '<>', $keepSession))->delete();
        LocalLogin::log('password.reset', $user->organization_id, new Actor('user', $user->id));
    }

    private function minimum(User $user): int
    {
        return $user->needsTwoFactor() ? PasswordRules::MIN_WITH_SECOND_FACTOR : PasswordRules::MIN_WITHOUT_SECOND_FACTOR;
    }
}
