<?php

namespace App\Models;

use App\Auth\SecondFactor;
use App\Enums\Role;
use App\Models\Concerns\TracksAuthor;
use App\Support\Organization as CurrentOrganization;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Person und lokales Konto (KONZEPT-ANMELDUNG, Modus local). Ohne E-Mail ist es nur eine Person der Planung ohne Anmeldung.
 * Eine Rolle je Konto; welche Schulen jemand sieht, steht in SchoolAssignment.
 * Geprüft wird immer das Recht (Gate), nie die Rolle.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $platform_id
 * @property string $name
 * @property string|null $short_name
 * @property string|null $email
 * @property string $password
 * @property Role $role
 * @property string|null $two_factor_secret
 * @property list<string>|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property int|null $two_factor_last_step
 * @property string|null $last_login_on
 * @property CarbonImmutable|null $disabled_at
 * @property int $lock_version
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, OptimisticLocking, RecordsDataChanges, TracksAuthor;

    protected $guarded = [];

    protected $attributes = ['lock_version' => 1];

    protected $hidden = ['password', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'array',
            'two_factor_confirmed_at' => 'immutable_datetime',
            'disabled_at' => 'immutable_datetime',
        ];
    }

    /** @param Builder<static> $query */
    public function scopeInOrganization(Builder $query): void
    {
        $query->where($query->qualifyColumn('organization_id'), CurrentOrganization::id());
    }

    /** @return HasMany<SchoolAssignment, $this> */
    public function schoolAssignments(): HasMany
    {
        return $this->hasMany(SchoolAssignment::class);
    }

    public function isActive(): bool
    {
        return $this->disabled_at === null;
    }

    /** Darf sich anmelden, sobald ein Passwort gesetzt ist. */
    public function hasAccount(): bool
    {
        return $this->email !== null;
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /** Rollen mit Rechten über die eigenen Angaben hinaus verlangen einen zweiten Faktor. */
    public function needsTwoFactor(): bool
    {
        return $this->role !== Role::Reader;
    }

    /**
     * Wirksame Rollen dieser Anfrage: ohne bestätigten zweiten Faktor nur die eigenen Angaben.
     *
     * @return list<string>
     */
    public function roleNames(): array
    {
        if (! $this->isActive()) {
            return [];
        }
        $roles = [Role::Reader->value];
        if (SecondFactor::confirmed()) {
            $roles[] = $this->role->value;
        }

        return array_values(array_unique($roles));
    }
}
