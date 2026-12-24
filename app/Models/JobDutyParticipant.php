<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Teilnahme am Gefäss: Personen mit allfälliger Abweichung.
 *
 * @property string $job_duty_id
 * @property string $staff_member_id
 * @property string|null $hours_override
 * @property-read JobDuty $jobDuty
 * @property-read StaffMember $staffMember
 */
class JobDutyParticipant extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'hours_override' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<JobDuty, $this> */
    public function jobDuty(): BelongsTo
    {
        return $this->belongsTo(JobDuty::class, 'job_duty_id');
    }

    /** @return BelongsTo<StaffMember, $this> */
    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id')->withTrashed();
    }
}
