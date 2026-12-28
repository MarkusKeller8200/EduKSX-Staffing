<?php

namespace App\Http\Controllers\Api;

use App\Auth\SecondFactor;
use App\Auth\SetupLink;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Present;
use App\Models\SchoolAssignment;
use App\Models\User;
use App\Services\AccountNotices;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Http\CursorPagination;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Konten verwalten (Administration); jede Änderung verlangt eine frische Bestätigung mit dem zweiten Faktor. */
class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return $this->json(CursorPagination::paginate(User::query()->inOrganization()->with('schoolAssignments'), $request, ['name'], 'name', Present::user(...)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateUser($request);
        $schoolIds = $data['school_ids'];
        $user = DB::transaction(function () use ($data, $schoolIds): User {
            $user = User::query()->create([...array_diff_key($data, ['school_ids' => 0]), 'organization_id' => $this->me()->organization_id, 'password' => Str::random(64)]);
            $this->assignSchools($user, $schoolIds);

            return $user;
        });
        $this->log('account.created', $user);

        return $this->json([...Present::user($user), 'setup_link' => $user->hasAccount() ? SetupLink::for($user) : null], 201, $user);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $user = $this->account($request, $id);
        $data = $this->validateUser($request, $user);
        if ($user->id === $this->me()->id && $data['role'] !== $user->role->value) {
            throw new ProblemException(409, 'own_account', 'Die eigene Rolle lässt sich nicht ändern.');
        }
        $roleChanged = $data['role'] !== $user->role->value;
        $emailChanged = $data['email'] !== $user->email;
        $previousEmail = $user->email;
        $schoolsChanged = DB::transaction(function () use ($user, $data): bool {
            $user->update(array_diff_key($data, ['school_ids' => 0]));

            return $this->assignSchools($user, $data['school_ids']);
        });
        if ($emailChanged) {
            $this->log('account.email_changed', $user);
        }
        if ($roleChanged) {
            $this->endSessions($user);
            $this->log('account.role_changed', $user, ['role' => $data['role']]);
        }
        if ($emailChanged || $roleChanged || $schoolsChanged) {
            $this->notify($user, $previousEmail);
        }

        return $this->json(Present::user($user), 200, $user);
    }

    /** Sperren beendet sofort alle Sitzungen; entsperren gibt den Zugang mit dem alten Passwort frei. */
    public function setActive(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $user = $this->account($request, $id);
        if ($user->id === $this->me()->id) {
            throw new ProblemException(409, 'own_account', 'Das eigene Konto lässt sich nicht sperren.');
        }
        $user->update(['disabled_at' => $data['is_active'] ? null : now()]);
        if (! $data['is_active']) {
            $this->endSessions($user);
        }
        $this->log($data['is_active'] ? 'account.enabled' : 'account.disabled', $user);
        $this->notify($user, $user->email);

        return $this->json(Present::user($user), 200, $user);
    }

    /** Neuer Einrichtungslink, z. B. nach einem vergessenen Passwort. */
    public function setupLink(Request $request, string $id): JsonResponse
    {
        $user = $this->account($request, $id);
        if (! $user->hasAccount()) {
            throw new ProblemException(409, 'no_account', 'Ohne E-Mail gibt es keine Anmeldung. Bitte zuerst eine E-Mail erfassen.');
        }
        $this->log('account.setup_link', $user);
        $this->notify($user, $user->email);

        return $this->json(['setup_link' => SetupLink::for($user)]);
    }

    /** Zweiten Faktor zurücksetzen (KONZEPT-ANMELDUNG §3c): nie für das eigene oder ein gleichrangiges Konto. */
    public function resetTwoFactor(Request $request, string $id): JsonResponse
    {
        $user = $this->account($request, $id);
        if ($user->id === $this->me()->id || $user->role === Role::Admin) {
            throw new ProblemException(409, 'server_only', 'Für dieses Konto geht das nur auf dem Server: php artisan staffing:zweiten-faktor-zuruecksetzen');
        }
        SecondFactor::reset($user);
        $this->endSessions($user);
        $this->log('mfa.reset', $user);
        $this->notify($user, $user->email);

        return $this->json(Present::user($user), 200, $user);
    }

    private function account(Request $request, string $id): User
    {
        $user = User::query()->inOrganization()->findOrFail($id);
        ETag::requireMatch($request, $user);

        return $user;
    }

    /** @return array{name: string, short_name: string|null, email: string|null, role: string, school_ids: list<string>} */
    private function validateUser(Request $request, ?User $user = null): array
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email'))) ?: null]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'short_name' => ['nullable', 'string', 'max:10'],
            // ohne E-Mail nur eine Person der Planung ohne Anmeldung; alle anderen Rollen brauchen ein Konto
            'email' => [Rule::requiredIf($request->input('role') !== Role::Reader->value), 'nullable', 'string', 'email', 'max:254', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::enum(Role::class)],
            'school_ids' => ['array', 'max:200'],
            'school_ids.*' => ['uuid', 'distinct', Rule::exists('schools', 'id')->where('organization_id', $this->me()->organization_id)],
        ]);
        $needsSchool = Role::from($data['role'])->needsSchool();

        return ['name' => $data['name'], 'short_name' => $data['short_name'] ?? null, 'email' => $data['email'] ?? null, 'role' => $data['role'], 'school_ids' => $needsSchool ? array_values($data['school_ids'] ?? []) : []];
    }

    /**
     * @param  list<string>  $schoolIds
     * @return bool ob sich etwas geändert hat
     */
    private function assignSchools(User $user, array $schoolIds): bool
    {
        $current = $user->schoolAssignments()->get();
        $current->reject(fn (SchoolAssignment $assignment): bool => in_array($assignment->school_id, $schoolIds, true))->each->delete();
        foreach (array_diff($schoolIds, $current->pluck('school_id')->all()) as $schoolId) {
            $user->schoolAssignments()->create(['school_id' => $schoolId]);
        }
        $hasChanged = $user->load('schoolAssignments')->schoolAssignments->pluck('school_id')->diff($current->pluck('school_id'))->isNotEmpty() || count($schoolIds) !== $current->count();
        if ($hasChanged) {
            $this->log('account.schools_changed', $user, ['schools' => count($schoolIds)]);
        }

        return $hasChanged;
    }

    /** E-Mail an die Person, wenn jemand anderes ihr Konto geändert hat (Auflage 12). */
    private function notify(User $user, ?string $email): void
    {
        if ($user->id !== $this->me()->id) {
            AccountNotices::mail($email);
        }
    }

    private function endSessions(User $user): void
    {
        DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
    }

    /** @param  array<string, mixed>  $details */
    private function log(string $event, User $user, array $details = []): void
    {
        LocalLogin::log($event, $user->organization_id, new Actor('user', $this->me()->id), ['user_id' => $user->id, ...$details]);
    }
}
