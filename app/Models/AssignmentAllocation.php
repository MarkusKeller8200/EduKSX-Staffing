<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Zuteilung: Anteil einer Person an einem Einsatz.
 *
 * @property string $assignment_id
 * @property string $staff_member_id
 * @property string $amount
 * @property-read Assignment $assignment
 * @property-read StaffMember $staffMember
 */
class AssignmentAllocation extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Assignment, $this> */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    /** @return BelongsTo<StaffMember, $this> */
    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id')->withTrashed();
    }
}
