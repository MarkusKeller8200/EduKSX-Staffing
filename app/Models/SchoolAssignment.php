<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Zuständigkeit für eine Schule: Schulen einer Schulleitung oder Leitung Tagesstrukturen.
 *
 * @property string $user_id
 * @property string $school_id
 * @property-read User $user
 * @property-read School $school
 */
class SchoolAssignment extends PlanningModel
{
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<School, $this> */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class, 'school_id');
    }
}
