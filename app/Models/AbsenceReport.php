<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rapport: gehaltene Lektionen je Tag.
 *
 * @property string $absence_id
 * @property string $held_on
 * @property string $lessons
 * @property-read Absence $absence
 */
class AbsenceReport extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'lessons' => 'decimal:1',
        ];
    }

    /** @return BelongsTo<Absence, $this> */
    public function absence(): BelongsTo
    {
        return $this->belongsTo(Absence::class, 'absence_id');
    }
}
