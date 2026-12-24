<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lektionentafel: Wochenlektionen und VZE eines Jahrgangs.
 *
 * @property string $school_year_id
 * @property string $code
 * @property string $name
 * @property string $fte
 * @property string $class_lessons
 * @property string|null $compulsory_lessons
 * @property string $municipal_lessons
 * @property string|null $remark
 * @property-read SchoolYear $schoolYear
 * @property-read Collection<int, LessonTableSubject> $subjects
 */
class LessonTable extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'fte' => 'decimal:4',
            'class_lessons' => 'decimal:2',
            'municipal_lessons' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<SchoolYear, $this> */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class, 'school_year_id');
    }

    /** @return HasMany<LessonTableSubject, $this> */
    public function subjects(): HasMany
    {
        return $this->hasMany(LessonTableSubject::class, 'lesson_table_id');
    }
}
