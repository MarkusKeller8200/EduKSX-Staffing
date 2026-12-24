<?php

namespace App\Models;

use App\Enums\AbsenceReason;
use App\Enums\AbsenceStatus;
use App\Enums\Funding;
use App\Models\Concerns\TracksDeletion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Ausfall: Abwesenheit mit Stellvertretung.
 *
 * @property string $staff_member_id
 * @property AbsenceReason $reason
 * @property string $valid_from
 * @property string $valid_until
 * @property string $weekly_lessons
 * @property string|null $substitute_id
 * @property Funding $funding
 * @property AbsenceStatus $status
 * @property-read StaffMember $staffMember
 * @property-read StaffMember|null $substitute
 * @property-read Collection<int, AbsenceReport> $reports
 */
class Absence extends PlanningModel
{
    use SoftDeletes, TracksDeletion;

    protected function casts(): array
    {
        return [
            'reason' => AbsenceReason::class,
            'weekly_lessons' => 'decimal:2',
            'funding' => Funding::class,
            'status' => AbsenceStatus::class,
        ];
    }

    /** @return BelongsTo<StaffMember, $this> */
    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id')->withTrashed();
    }

    /** @return BelongsTo<StaffMember, $this> */
    public function substitute(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'substitute_id')->withTrashed();
    }

    /** @return HasMany<AbsenceReport, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(AbsenceReport::class, 'absence_id');
    }
}
