<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Klassenlehrperson: Stundenanteil je Klasse.
 *
 * @property string $class_id
 * @property string $staff_member_id
 * @property string|null $hours
 * @property-read SchoolClass $class
 * @property-read StaffMember $staffMember
 */
class ClassTeacher extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'hours' => 'decimal:2',
        ];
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
