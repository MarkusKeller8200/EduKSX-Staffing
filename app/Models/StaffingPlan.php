<?php

namespace App\Models;

use App\Enums\PlanStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Stellenplan: Planung einer Schule für ein Schuljahr.
 *
 * @property string $school_id
 * @property string $school_year_id
 * @property int $student_count
 * @property int|null $updated_student_count
 * @property string $social_index
 * @property int $gsl_first_year_count
 * @property int $gsl_following_year_count
 * @property string $therapy_fte
 * @property PlanStatus $status
 * @property bool $is_budget_locked
 * @property bool $is_care_released
 * @property-read School $school
 * @property-read SchoolYear $schoolYear
 * @property-read Collection<int, StaffingPlanCoordination> $coordinations
 */
class StaffingPlan extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'student_count' => 'integer',
            'updated_student_count' => 'integer',
            'social_index' => 'decimal:2',
            'gsl_first_year_count' => 'integer',
            'gsl_following_year_count' => 'integer',
            'therapy_fte' => 'decimal:4',
            'status' => PlanStatus::class,
            'is_budget_locked' => 'boolean',
            'is_care_released' => 'boolean',
        ];
    }

    /** @return BelongsTo<School, $this> */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    /** @return BelongsTo<SchoolYear, $this> */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class, 'school_year_id');
    }

    /** @return HasMany<StaffingPlanCoordination, $this> */
    public function coordinations(): HasMany
    {
        return $this->hasMany(StaffingPlanCoordination::class, 'staffing_plan_id');
    }
}
