<?php

namespace App\Models;

use App\Enums\SchoolLevel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kantonale Vorgaben: Werte je Schuljahr und Schulstufe.
 *
 * @property string $school_year_id
 * @property SchoolLevel $school_level
 * @property string $canton
 * @property int $reference_year
 * @property string $hours_per_annual_lesson
 * @property string $induction_hours_per_lesson
 * @property string $class_teacher_hours
 * @property string $school_allowance_hours
 * @property string $collaboration_allowance_hours
 * @property string $training_allowance_hours
 * @property string $gross_annual_hours
 * @property string $full_time_hours
 * @property string $minimum_workload_percent
 * @property string $maximum_workload_percent
 * @property string $minimum_teaching_share_percent
 * @property string $class_teacher_minimum_lessons
 * @property string $custodian_maximum_hours
 * @property string $lessons_per_fte
 * @property string $base_value
 * @property string $correction_factor
 * @property string $principal_base_fte
 * @property string $principal_per_fte
 * @property string $principal_large_per_25_fte
 * @property string $design_pool_per_fte
 * @property string $coordination_per_fte
 * @property string $therapy_max_per_100_students
 * @property string $gsl_first_year_lessons
 * @property string $gsl_following_year_lessons
 * @property string $substitute_pool_maximum_weeks
 * @property string $care_ratio
 * @property string $care_minimum_staff
 * @property string $school_weeks
 * @property string $care_annual_hours
 * @property array<string, int> $maximum_class_sizes
 * @property string|null $source
 * @property bool $is_verified
 * @property-read SchoolYear $schoolYear
 * @property-read Collection<int, PlanningParameterAgeBand> $ageBands
 */
class PlanningParameter extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'school_level' => SchoolLevel::class,
            'reference_year' => 'integer',
            'hours_per_annual_lesson' => 'decimal:2',
            'induction_hours_per_lesson' => 'decimal:2',
            'class_teacher_hours' => 'decimal:2',
            'school_allowance_hours' => 'decimal:2',
            'collaboration_allowance_hours' => 'decimal:2',
            'training_allowance_hours' => 'decimal:2',
            'gross_annual_hours' => 'decimal:2',
            'full_time_hours' => 'decimal:2',
            'minimum_workload_percent' => 'decimal:2',
            'maximum_workload_percent' => 'decimal:2',
            'minimum_teaching_share_percent' => 'decimal:2',
            'class_teacher_minimum_lessons' => 'decimal:2',
            'custodian_maximum_hours' => 'decimal:2',
            'lessons_per_fte' => 'decimal:2',
            'base_value' => 'decimal:4',
            'correction_factor' => 'decimal:4',
            'principal_base_fte' => 'decimal:4',
            'principal_per_fte' => 'decimal:4',
            'principal_large_per_25_fte' => 'decimal:4',
            'design_pool_per_fte' => 'decimal:4',
            'coordination_per_fte' => 'decimal:4',
            'therapy_max_per_100_students' => 'decimal:4',
            'gsl_first_year_lessons' => 'decimal:3',
            'gsl_following_year_lessons' => 'decimal:3',
            'substitute_pool_maximum_weeks' => 'decimal:2',
            'care_ratio' => 'decimal:2',
            'care_minimum_staff' => 'decimal:2',
            'school_weeks' => 'decimal:2',
            'care_annual_hours' => 'decimal:2',
            'maximum_class_sizes' => 'array',
            'is_verified' => 'boolean',
        ];
    }

    /** @return BelongsTo<SchoolYear, $this> */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class, 'school_year_id');
    }

    /** @return HasMany<PlanningParameterAgeBand, $this> */
    public function ageBands(): HasMany
    {
        return $this->hasMany(PlanningParameterAgeBand::class, 'planning_parameter_id');
    }
}
