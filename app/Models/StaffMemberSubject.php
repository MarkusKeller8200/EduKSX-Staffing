<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fach einer Person: Fächer, die eine Person unterrichten kann.
 *
 * @property string $staff_member_id
 * @property string $subject_id
 * @property-read StaffMember $staffMember
 * @property-read Subject $subject
 */
class StaffMemberSubject extends PlanningModel
{
    /** @return BelongsTo<StaffMember, $this> */
    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id')->withTrashed();
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }
}
