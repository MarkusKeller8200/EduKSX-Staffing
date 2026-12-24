<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Koordination Sekundarschule: Anteil je koordinierende Person.
 *
 * @property string $staffing_plan_id
 * @property string $staff_member_id
 * @property string $fte
 * @property-read StaffingPlan $staffingPlan
 * @property-read StaffMember $staffMember
 */
class StaffingPlanCoordination extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'fte' => 'decimal:4',
        ];
    }

    /** @return BelongsTo<StaffingPlan, $this> */
    public function staffingPlan(): BelongsTo
    {
        return $this->belongsTo(StaffingPlan::class, 'staffing_plan_id');
    }

    /** @return BelongsTo<StaffMember, $this> */
    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id')->withTrashed();
    }
}
