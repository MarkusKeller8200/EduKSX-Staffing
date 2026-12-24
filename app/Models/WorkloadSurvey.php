<?php

namespace App\Models;

use App\Enums\ClassTeacherWish;
use App\Enums\Continuation;
use App\Enums\SurveyStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pensenumfrage: Wünsche einer Person für das Schuljahr.
 *
 * @property string $staff_member_id
 * @property SurveyStatus $status
 * @property Continuation|null $continuation
 * @property string|null $desired_workload_percent
 * @property string|null $desired_lessons
 * @property string|null $levels
 * @property string|null $subjects_wish
 * @property ClassTeacherWish|null $class_teacher_wish
 * @property string|null $wishes
 * @property string|null $blocked_times
 * @property string|null $free_days
 * @property string|null $remark
 * @property CarbonImmutable|null $invited_at
 * @property CarbonImmutable|null $reminded_at
 * @property CarbonImmutable|null $submitted_at
 * @property-read StaffMember $staffMember
 * @property-read Collection<int, WorkloadSurveyAnswer> $answers
 */
class WorkloadSurvey extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'status' => SurveyStatus::class,
            'continuation' => Continuation::class,
            'desired_workload_percent' => 'decimal:2',
            'desired_lessons' => 'decimal:2',
            'class_teacher_wish' => ClassTeacherWish::class,
            'invited_at' => 'immutable_datetime',
            'reminded_at' => 'immutable_datetime',
            'submitted_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<StaffMember, $this> */
    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id')->withTrashed();
    }

    /** @return HasMany<WorkloadSurveyAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(WorkloadSurveyAnswer::class, 'workload_survey_id');
    }
}
