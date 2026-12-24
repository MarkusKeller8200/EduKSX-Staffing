<?php

namespace App\Models;

use App\Enums\ReleaseStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Freigabe: eingefrorener Stand des Pensums einer Person.
 *
 * @property string $staff_member_id
 * @property ReleaseStatus $status
 * @property array<string, mixed> $snapshot
 * @property CarbonImmutable $released_at
 * @property string $released_by_id
 * @property CarbonImmutable|null $employed_at
 * @property string|null $employed_by_id
 * @property CarbonImmutable|null $changed_at
 * @property string|null $changed_fingerprint
 * @property CarbonImmutable|null $acknowledged_at
 * @property string|null $remark
 * @property string|null $administration_note
 * @property-read StaffMember $staffMember
 */
class Release extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'status' => ReleaseStatus::class,
            'snapshot' => 'array',
            'released_at' => 'immutable_datetime',
            'employed_at' => 'immutable_datetime',
            'changed_at' => 'immutable_datetime',
            'acknowledged_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<StaffMember, $this> */
    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id')->withTrashed();
    }
}
