<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use App\Enums\ReviewType;
use App\Models\Concerns\TracksDeletion;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Personalgespräch: Beurteilung, Probezeitgespräch, Unterrichtsbesuch.
 *
 * @property string $user_id
 * @property string $school_id
 * @property ReviewType $review_type
 * @property string $held_on
 * @property ReviewStatus $status
 * @property string|null $preparation
 * @property string|null $result
 * @property bool $is_shared
 * @property bool $is_shared_with_administration
 * @property string|null $lead_user_id
 * @property-read User $user
 * @property-read User|null $leadUser
 */
class StaffReview extends PlanningModel
{
    use SoftDeletes, TracksDeletion;

    protected function casts(): array
    {
        return [
            'review_type' => ReviewType::class,
            'status' => ReviewStatus::class,
            'is_shared' => 'boolean',
            'is_shared_with_administration' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function leadUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_user_id');
    }
}
