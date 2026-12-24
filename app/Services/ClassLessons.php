<?php

namespace App\Services;

use App\Enums\AssignmentGroup;
use App\Enums\Unit;
use App\Models\Assignment;
use App\Models\PlanResource;
use App\Models\SchoolClass;
use App\Models\Subject;

/** Klassenlektionen aus der Lektionentafel (ST-Z13). Bestehende Einsätze bleiben unverändert. */
final class ClassLessons
{
    /** @return int Anzahl neuer Einsätze */
    public static function create(SchoolClass $class): int
    {
        $class->load('lessonTable.subjects.subject');
        $resources = PlanResource::query()->where('staffing_plan_id', $class->staffing_plan_id)->pluck('id', 'code');
        $existing = Assignment::query()->where('class_id', $class->id)->where('is_additional', false)->pluck('subject_id')->flip();
        $created = 0;
        if (isset($resources['teaching'])) {
            foreach ($class->lessonTable->subjects->sortBy('subject.sort_order') as $entry) {
                if ($existing->has($entry->subject_id)) {
                    continue;
                }
                Assignment::query()->create([
                    'staffing_plan_id' => $class->staffing_plan_id, 'assignment_group' => AssignmentGroup::ClassLesson, 'class_id' => $class->id, 'subject_id' => $entry->subject_id,
                    'unit' => Unit::WeeklyLessons, 'student_lessons' => $entry->weekly_lessons, 'is_half_class' => $entry->is_half_class, 'resource_id' => $resources['teaching'],
                ]);
                $created++;
            }
        }
        $elective = Subject::query()->where('code', 'KOM')->value('id');
        if ((float) $class->lessonTable->municipal_lessons > 0 && isset($resources['municipal_lessons']) && $elective !== null && ! $existing->has($elective)) {
            Assignment::query()->create([
                'staffing_plan_id' => $class->staffing_plan_id, 'assignment_group' => AssignmentGroup::OtherLesson, 'category' => 'Wahlfach', 'class_id' => $class->id, 'subject_id' => $elective,
                'unit' => Unit::WeeklyLessons, 'student_lessons' => $class->lessonTable->municipal_lessons, 'resource_id' => $resources['municipal_lessons'],
            ]);
            $created++;
        }

        return $created;
    }
}
