<?php

namespace App\Support;

use App\Api\Definition;
use App\Api\Scope;
use App\Models\DossierCategory;
use App\Models\DossierEntry;
use App\Models\PlanningModel;
use App\Models\SchoolAssignment;
use App\Models\StaffingPlan;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Welche Schulen eine Person sieht (KONZEPT-STAFFING §6 Rechte, «eigene Schule»): Schulverwaltung und Administration
 * alle Schulen der Schulgemeinde, Schulleitung und Leitung Tagesstrukturen nur zugewiesene.
 */
final class SchoolAccess
{
    /** @return list<string>|null null = alle Schulen */
    public static function schoolIds(User $user): ?array
    {
        if (Gate::forUser($user)->allows('schools.read_all')) {
            return null;
        }

        return once(fn (): array => array_values(SchoolAssignment::query()->where('user_id', $user->id)->pluck('school_id')->all()));
    }

    /** @return Builder<StaffingPlan> */
    public static function plans(User $user): Builder
    {
        $ids = self::schoolIds($user);

        return StaffingPlan::query()->when($ids !== null, fn (Builder $query) => $query->whereIn('school_id', $ids));
    }

    public static function plan(User $user, string $id): StaffingPlan
    {
        return self::plans($user)->findOrFail($id);
    }

    public static function member(User $user, string $id): StaffMember
    {
        return StaffMember::query()->whereIn('staffing_plan_id', self::plans($user)->select('id'))->findOrFail($id);
    }

    /** @return Builder<User> Personen, die an einer sichtbaren Schule geplant sind oder waren */
    public static function people(User $user): Builder
    {
        return User::query()->inOrganization()->when(self::schoolIds($user) !== null, fn (Builder $query) => $query
            ->whereIn('id', StaffMember::query()->whereIn('staffing_plan_id', self::plans($user)->select('id'))->select('user_id')));
    }

    /**
     * Zeilen einer Ressource, die diese Person sehen darf.
     *
     * @return Builder<covariant PlanningModel>
     */
    public static function query(Definition $definition, User $user): Builder
    {
        $query = $definition->model::query();
        if ($definition->children !== []) {
            $query->with(array_values(array_map(fn ($child): string => $child->relation, $definition->children)));
        }
        match ($definition->scope) {
            Scope::Organization => null,
            Scope::Plan => $definition->model === StaffingPlan::class
                ? $query->whereIn('id', self::plans($user)->select('id'))
                : $query->whereIn('staffing_plan_id', self::plans($user)->select('id')),
            Scope::Member => $query->whereIn('staff_member_id', StaffMember::query()->whereIn('staffing_plan_id', self::plans($user)->select('id'))->select('id')),
            // Gespräche und Dossier gehören zu einer Schule; das eigene Dossier führt eine andere Person
            Scope::Person => $query->whereNot('user_id', $user->id)
                ->when(self::schoolIds($user) !== null, fn (Builder $query) => $query->whereIn('school_id', self::schoolIds($user))),
        };
        if ($definition->scope === Scope::Person && Gate::forUser($user)->denies('dossier.read')) {
            // Schulverwaltung: nur die Anstellung und ausdrücklich Freigegebenes (ST-I5)
            $query->where(function (Builder $query) use ($definition): void {
                $query->where('is_shared_with_administration', true);
                if ($definition->model === DossierEntry::class) {
                    $query->orWhereIn('dossier_category_id', DossierCategory::query()->where('is_employment', true)->select('id'));
                }
            });
        }

        return $query;
    }
}
