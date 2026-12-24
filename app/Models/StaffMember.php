<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Enums\StaffType;
use App\Models\Concerns\TracksDeletion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Person in der Planung: Angaben zur Person je Planung.
 *
 * @property string $staffing_plan_id
 * @property string $user_id
 * @property StaffType $staff_type
 * @property EmploymentType $employment_type
 * @property string|null $birth_on
 * @property string|null $agreed_workload_percent
 * @property string|null $previous_workload_percent
 * @property bool $is_in_induction
 * @property bool $is_new
 * @property bool $is_career_changer
 * @property string|null $entry_on
 * @property string|null $exit_on
 * @property string|null $remark
 * @property string|null $workload_remark
 * @property-read StaffingPlan $staffingPlan
 * @property-read User $user
 * @property-read Collection<int, StaffMemberSubject> $subjects
 */
class StaffMember extends PlanningModel
{
    use SoftDeletes, TracksDeletion;

    protected function casts(): array
    {
        return [
            'staff_type' => StaffType::class,
            'employment_type' => EmploymentType::class,
            'agreed_workload_percent' => 'decimal:2',
            'previous_workload_percent' => 'decimal:2',
            'is_in_induction' => 'boolean',
            'is_new' => 'boolean',
            'is_career_changer' => 'boolean',
        ];
    }

    /** @return BelongsTo<StaffingPlan, $this> */
    public function staffingPlan(): BelongsTo
    {
        return $this->belongsTo(StaffingPlan::class, 'staffing_plan_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<StaffMemberSubject, $this> */
    public function subjects(): HasMany
    {
        return $this->hasMany(StaffMemberSubject::class, 'staff_member_id');
    }
}
