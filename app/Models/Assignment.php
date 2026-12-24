<?php

namespace App\Models;

use App\Enums\AssignmentGroup;
use App\Enums\EmploymentType;
use App\Enums\Unit;
use App\Models\Concerns\TracksDeletion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Einsatz: Gefäss der Planung: Lektionen oder Anstellung.
 *
 * @property string $staffing_plan_id
 * @property AssignmentGroup $assignment_group
 * @property string|null $category
 * @property string|null $name
 * @property string|null $class_id
 * @property string|null $subject_id
 * @property string|null $level
 * @property Unit $unit
 * @property string|null $student_lessons
 * @property string|null $teacher_amount
 * @property bool $is_half_class
 * @property bool $is_first_semester
 * @property bool $is_second_semester
 * @property string|null $hours_factor
 * @property bool $is_additional
 * @property EmploymentType|null $employment_type
 * @property string $resource_id
 * @property string|null $remark
 * @property-read StaffingPlan $staffingPlan
 * @property-read SchoolClass|null $class
 * @property-read Subject|null $subject
 * @property-read resource $resource
 * @property-read Collection<int, AssignmentAllocation> $allocations
 */
class Assignment extends PlanningModel
{
    use SoftDeletes, TracksDeletion;

    protected function casts(): array
    {
        return [
            'assignment_group' => AssignmentGroup::class,
            'unit' => Unit::class,
            'student_lessons' => 'decimal:2',
            'teacher_amount' => 'decimal:2',
            'is_half_class' => 'boolean',
            'is_first_semester' => 'boolean',
            'is_second_semester' => 'boolean',
            'hours_factor' => 'decimal:2',
            'is_additional' => 'boolean',
            'employment_type' => EmploymentType::class,
        ];
    }

    /** @return BelongsTo<StaffingPlan, $this> */
    public function staffingPlan(): BelongsTo
    {
        return $this->belongsTo(StaffingPlan::class, 'staffing_plan_id');
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    /** @return BelongsTo<PlanResource, $this> */
    public function resource(): BelongsTo
    {
        return $this->belongsTo(PlanResource::class, 'resource_id');
    }

    /** @return HasMany<AssignmentAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(AssignmentAllocation::class, 'assignment_id');
    }
}
