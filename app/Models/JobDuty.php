<?php

namespace App\Models;

use App\Enums\DutyArea;
use App\Enums\DutyFunding;
use App\Enums\DutyRule;
use App\Models\Concerns\TracksDeletion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Gefäss des Berufsauftrags: Aufgaben, Ämter und Kustodien.
 *
 * @property string $staffing_plan_id
 * @property string $name
 * @property string|null $code
 * @property DutyArea $area
 * @property DutyFunding $funding_type
 * @property DutyRule $rule_type
 * @property string|null $hours
 * @property string|null $base_hours
 * @property string|null $base_up_to_lessons
 * @property string|null $full_from_lessons
 * @property string|null $maximum_hours
 * @property int|null $session_count
 * @property string|null $attendance_hours
 * @property string|null $preparation_hours
 * @property bool $is_relief
 * @property bool $is_office
 * @property bool $is_custodianship
 * @property bool $is_compensated
 * @property string|null $target_hours
 * @property string|null $resource_id
 * @property string|null $description
 * @property string|null $remark
 * @property-read StaffingPlan $staffingPlan
 * @property-read resource|null $resource
 * @property-read Collection<int, JobDutyParticipant> $participants
 */
class JobDuty extends PlanningModel
{
    use SoftDeletes, TracksDeletion;

    protected function casts(): array
    {
        return [
            'area' => DutyArea::class,
            'funding_type' => DutyFunding::class,
            'rule_type' => DutyRule::class,
            'hours' => 'decimal:2',
            'base_hours' => 'decimal:2',
            'base_up_to_lessons' => 'decimal:2',
            'full_from_lessons' => 'decimal:2',
            'maximum_hours' => 'decimal:2',
            'session_count' => 'integer',
            'attendance_hours' => 'decimal:2',
            'preparation_hours' => 'decimal:2',
            'is_relief' => 'boolean',
            'is_office' => 'boolean',
            'is_custodianship' => 'boolean',
            'is_compensated' => 'boolean',
            'target_hours' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<StaffingPlan, $this> */
    public function staffingPlan(): BelongsTo
    {
        return $this->belongsTo(StaffingPlan::class, 'staffing_plan_id');
    }

    /** @return BelongsTo<PlanResource, $this> */
    public function resource(): BelongsTo
    {
        return $this->belongsTo(PlanResource::class, 'resource_id');
    }

    /** @return HasMany<JobDutyParticipant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(JobDutyParticipant::class, 'job_duty_id');
    }
}
