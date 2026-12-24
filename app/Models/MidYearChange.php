<?php

namespace App\Models;

use App\Enums\ChangeStatus;
use App\Enums\Funding;
use App\Models\Concerns\TracksDeletion;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Mutation im Schuljahr: z. B. Teamteaching oder Teilung.
 *
 * @property string $staffing_plan_id
 * @property string|null $class_id
 * @property string $change_type
 * @property string $reason
 * @property string $weekly_lessons
 * @property Funding $funding
 * @property string|null $staff_member_id
 * @property string $starts_on
 * @property ChangeStatus $status
 * @property-read StaffingPlan $staffingPlan
 * @property-read SchoolClass|null $class
 * @property-read StaffMember|null $staffMember
 */
class MidYearChange extends PlanningModel
{
    use SoftDeletes, TracksDeletion;

    protected function casts(): array
    {
        return [
            'weekly_lessons' => 'decimal:2',
            'funding' => Funding::class,
            'status' => ChangeStatus::class,
        ];
    }

    /** @return BelongsTo<StaffingPlan, $this> */
    public function staffingPlan(): BelongsTo
    {
        return $this->belongsTo(StaffingPlan::class, 'staffing_plan_id');
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /** @return BelongsTo<StaffMember, $this> */
    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id')->withTrashed();
    }
}
