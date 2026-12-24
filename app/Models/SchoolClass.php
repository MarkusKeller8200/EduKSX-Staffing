<?php

namespace App\Models;

use App\Models\Concerns\TracksDeletion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Klasse: Klassen der Planung ohne Namen von Schüler:innen.
 *
 * @property string $staffing_plan_id
 * @property string $code
 * @property int $grade
 * @property string|null $track
 * @property string $lesson_table_id
 * @property int $student_count
 * @property string|null $previous_code
 * @property string|null $remark
 * @property-read StaffingPlan $staffingPlan
 * @property-read LessonTable $lessonTable
 * @property-read Collection<int, ClassTeacher> $teachers
 */
class SchoolClass extends PlanningModel
{
    use SoftDeletes, TracksDeletion;

    protected $table = 'classes';

    protected function casts(): array
    {
        return [
            'grade' => 'integer',
            'student_count' => 'integer',
        ];
    }

    /** @return BelongsTo<StaffingPlan, $this> */
    public function staffingPlan(): BelongsTo
    {
        return $this->belongsTo(StaffingPlan::class, 'staffing_plan_id');
    }

    /** @return BelongsTo<LessonTable, $this> */
    public function lessonTable(): BelongsTo
    {
        return $this->belongsTo(LessonTable::class, 'lesson_table_id');
    }

    /** @return HasMany<ClassTeacher, $this> */
    public function teachers(): HasMany
    {
        return $this->hasMany(ClassTeacher::class, 'class_id');
    }
}
