<?php

namespace App\Models;

use App\Services\PlannerDeadlines;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Frist: Termine im Jahresablauf der Planung.
 *
 * @property string $school_year_id
 * @property string $due_on
 * @property string $title
 * @property string $responsible_role
 * @property string|null $law_reference
 * @property bool $is_done
 * @property-read SchoolYear $schoolYear
 */
class Deadline extends PlanningModel
{
    protected static function booted(): void
    {
        static::saved(PlannerDeadlines::changed(...));
        static::deleted(PlannerDeadlines::changed(...));
    }

    protected function casts(): array
    {
        return [
            'is_done' => 'boolean',
        ];
    }

    /** @return BelongsTo<SchoolYear, $this> */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class, 'school_year_id');
    }
}
