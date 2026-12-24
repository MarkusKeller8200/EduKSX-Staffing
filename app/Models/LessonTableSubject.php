<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fach der Lektionentafel: Wochenlektionen je Fach.
 *
 * @property string $lesson_table_id
 * @property string $subject_id
 * @property string $weekly_lessons
 * @property bool $is_half_class
 * @property-read LessonTable $lessonTable
 * @property-read Subject $subject
 */
class LessonTableSubject extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'weekly_lessons' => 'decimal:2',
            'is_half_class' => 'boolean',
        ];
    }

    /** @return BelongsTo<LessonTable, $this> */
    public function lessonTable(): BelongsTo
    {
        return $this->belongsTo(LessonTable::class, 'lesson_table_id');
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }
}
