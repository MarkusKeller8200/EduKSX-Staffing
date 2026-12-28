<?php

namespace App\Api;

use App\Enums\AbsenceReason;
use App\Enums\AbsenceStatus;
use App\Enums\AssignmentGroup;
use App\Enums\ChangeStatus;
use App\Enums\ClassTeacherWish;
use App\Enums\Continuation;
use App\Enums\DutyArea;
use App\Enums\DutyFunding;
use App\Enums\DutyRule;
use App\Enums\EmploymentType;
use App\Enums\Funding;
use App\Enums\PlanStatus;
use App\Enums\ReleaseStatus;
use App\Enums\ReviewStatus;
use App\Enums\ReviewType;
use App\Enums\SchoolLevel;
use App\Enums\StaffType;
use App\Enums\SurveyStatus;
use App\Enums\Unit;
use App\Models\Absence;
use App\Models\AbsenceReport;
use App\Models\Assignment;
use App\Models\AssignmentAllocation;
use App\Models\CareOffering;
use App\Models\ClassTeacher;
use App\Models\Deadline;
use App\Models\DossierCategory;
use App\Models\DossierEntry;
use App\Models\DossierTemplate;
use App\Models\JobDuty;
use App\Models\JobDutyParticipant;
use App\Models\LessonTable;
use App\Models\LessonTableSubject;
use App\Models\MidYearChange;
use App\Models\PlanningParameter;
use App\Models\PlanningParameterAgeBand;
use App\Models\PlanResource;
use App\Models\Release;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\StaffingPlan;
use App\Models\StaffingPlanCoordination;
use App\Models\StaffMember;
use App\Models\StaffMemberSubject;
use App\Models\StaffReview;
use App\Models\Subject;
use App\Models\SurveyQuestion;
use App\Models\WorkloadSurvey;
use App\Models\WorkloadSurveyAnswer;

/**
 * Alle Ressourcen der API an einer Stelle. Daraus entstehen Prüfung der Eingaben, Ausgabe, Formulare der Oberfläche und
 * die OpenAPI-Beschreibung (KONZEPT-STAFFING §6 API). Bezeichnungen und Hinweise stehen im Datenkatalog (StaffingTables).
 */
final class Definitions
{
    /** @var array<string, Definition>|null */
    private static ?array $all = null;

    /** @return array<string, Definition> */
    public static function all(): array
    {
        return self::$all ??= [
            'schools' => new Definition(
                School::class, Scope::Organization, read: ['planning.read_school', 'care.read_school'], write: ['parameters.write'],
                fields: [
                    'name' => 'string:120',
                    'short_name' => 'string?:20',
                    'school_level' => 'enum:'.SchoolLevel::class,
                    'platform_id' => 'uuid?',
                    'has_extra_vacation_resource' => 'boolean:0',
                ],
            ),
            'school-years' => new Definition(
                SchoolYear::class, Scope::Organization, read: ['planning.read_school', 'care.read_school'], write: ['parameters.write'],
                fields: [
                    'name' => 'string:9',
                    'starts_on' => 'date',
                    'ends_on' => 'date',
                    'platform_id' => 'uuid?',
                ],
            ),
            'planning-parameters' => new Definition(
                PlanningParameter::class, Scope::Organization, read: ['planning.read_school'], write: ['parameters.write'],
                fields: [
                    'school_year_id' => 'ref:school-years',
                    'school_level' => 'enum:'.SchoolLevel::class,
                    'canton' => 'string:2',
                    'reference_year' => 'integer',
                    'hours_per_annual_lesson' => 'decimal:6,2',
                    'induction_hours_per_lesson' => 'decimal:6,2',
                    'class_teacher_hours' => 'decimal:6,2',
                    'school_allowance_hours' => 'decimal:6,2',
                    'collaboration_allowance_hours' => 'decimal:6,2',
                    'training_allowance_hours' => 'decimal:6,2',
                    'gross_annual_hours' => 'decimal:7,2',
                    'full_time_hours' => 'decimal:7,2',
                    'minimum_workload_percent' => 'decimal:5,2',
                    'maximum_workload_percent' => 'decimal:5,2',
                    'minimum_teaching_share_percent' => 'decimal:5,2',
                    'class_teacher_minimum_lessons' => 'decimal:5,2',
                    'custodian_maximum_hours' => 'decimal:6,2',
                    'lessons_per_fte' => 'decimal:6,2',
                    'base_value' => 'decimal:10,4',
                    'correction_factor' => 'decimal:8,4',
                    'principal_base_fte' => 'decimal:6,4',
                    'principal_per_fte' => 'decimal:6,4',
                    'principal_large_per_25_fte' => 'decimal:6,4',
                    'design_pool_per_fte' => 'decimal:6,4',
                    'coordination_per_fte' => 'decimal:6,4',
                    'therapy_max_per_100_students' => 'decimal:6,4',
                    'gsl_first_year_lessons' => 'decimal:6,3',
                    'gsl_following_year_lessons' => 'decimal:6,3',
                    'substitute_pool_maximum_weeks' => 'decimal:5,2',
                    'care_ratio' => 'decimal:5,2',
                    'care_minimum_staff' => 'decimal:5,2',
                    'school_weeks' => 'decimal:5,2',
                    'care_annual_hours' => 'decimal:7,2',
                    'maximum_class_sizes' => 'json',
                    'source' => 'string?:500',
                    'is_verified' => 'boolean:0',
                ],
                children: [
                    'age_bands' => new Child(PlanningParameterAgeBand::class, 'ageBands', [
                        'maximum_age' => 'integer',
                        'net_hours' => 'decimal:7,2',
                        'vacation_days' => 'integer',
                    ]),
                ],
                rules: ['reference_year' => ['between:2000,2100']],
            ),
            'subjects' => new Definition(
                Subject::class, Scope::Organization, read: ['planning.read_school'], write: ['parameters.write'],
                fields: [
                    'code' => 'string:10',
                    'name' => 'string:80',
                    'sort_order' => 'integer:0',
                    'is_active' => 'boolean:1',
                ],
            ),
            'lesson-tables' => new Definition(
                LessonTable::class, Scope::Organization, read: ['planning.read_school'], write: ['parameters.write'],
                fields: [
                    'school_year_id' => 'ref:school-years',
                    'code' => 'string:10',
                    'name' => 'string:80',
                    'fte' => 'decimal:8,4',
                    'class_lessons' => 'decimal:6,2',
                    'compulsory_lessons' => 'string?:20',
                    'municipal_lessons' => 'decimal:6,2',
                    'remark' => 'string?:300',
                ],
                children: [
                    'subjects' => new Child(LessonTableSubject::class, 'subjects', [
                        'subject_id' => 'ref:subjects',
                        'weekly_lessons' => 'decimal:6,2',
                        'is_half_class' => 'boolean:0',
                    ]),
                ],
            ),
            'deadlines' => new Definition(
                Deadline::class, Scope::Organization, read: ['planning.read_school'], write: ['parameters.write'],
                fields: [
                    'school_year_id' => 'ref:school-years',
                    'due_on' => 'date',
                    'title' => 'string:200',
                    'responsible_role' => 'string:80',
                    'law_reference' => 'string?:40',
                    'is_done' => 'boolean:0',
                ],
            ),
            'dossier-categories' => new Definition(
                DossierCategory::class, Scope::Organization, read: ['dossier.read', 'dossier.employment'], write: ['dossier.employment'],
                fields: [
                    'name' => 'string:80',
                    'sort_order' => 'integer:0',
                    'is_employment' => 'boolean:0',
                    'retention_years' => 'integer?',
                ],
                children: [
                    'templates' => new Child(DossierTemplate::class, 'templates', [
                        'title' => 'string:120',
                    ]),
                ],
                rules: ['retention_years' => ['between:5,50']],   // kürzer hiesse: Der nächste Löschlauf entfernt laufende Akten
            ),
            'staffing-plans' => new Definition(
                StaffingPlan::class, Scope::Plan, read: ['planning.read_school', 'care.read_school'], write: ['parameters.write'],
                fields: [
                    'school_id' => 'ref:schools',
                    'school_year_id' => 'ref:school-years',
                    'student_count' => 'integer:0',
                    'updated_student_count' => 'integer?',
                    'social_index' => 'decimal:6,2',
                    'gsl_first_year_count' => 'integer:0',
                    'gsl_following_year_count' => 'integer:0',
                    'therapy_fte' => 'decimal:8,4',
                    'status' => 'enum:'.PlanStatus::class,
                    'is_budget_locked' => 'boolean:0',
                    'is_care_released' => 'boolean:0',
                ],
                children: [
                    'coordinations' => new Child(StaffingPlanCoordination::class, 'coordinations', [
                        'staff_member_id' => 'ref:staff-members',
                        'fte' => 'decimal:8,4',
                    ]),
                ],
                readOnly: ['is_budget_locked', 'is_care_released'],
            ),
            'staff-members' => new Definition(
                StaffMember::class, Scope::Plan, read: ['planning.read_school'], write: ['planning.write'],
                fields: [
                    'staffing_plan_id' => 'ref:staffing-plans',
                    'user_id' => 'ref:people',
                    'staff_type' => 'enum:'.StaffType::class,
                    'employment_type' => 'enum:'.EmploymentType::class,
                    'birth_on' => 'date?',
                    'agreed_workload_percent' => 'decimal?:5,2',
                    'previous_workload_percent' => 'decimal?:5,2',
                    'is_in_induction' => 'boolean:0',
                    'is_new' => 'boolean:0',
                    'is_career_changer' => 'boolean:0',
                    'entry_on' => 'date?',
                    'exit_on' => 'date?',
                    'remark' => 'string?:1000',
                    'workload_remark' => 'string?:1000',
                ],
                children: [
                    'subjects' => new Child(StaffMemberSubject::class, 'subjects', [
                        'subject_id' => 'ref:subjects',
                    ]),
                ],
            ),
            'classes' => new Definition(
                SchoolClass::class, Scope::Plan, read: ['planning.read_school'], write: ['planning.write'],
                fields: [
                    'staffing_plan_id' => 'ref:staffing-plans',
                    'code' => 'string:20',
                    'grade' => 'integer',
                    'track' => 'string?:5',
                    'lesson_table_id' => 'ref:lesson-tables',
                    'student_count' => 'integer:0',
                    'previous_code' => 'string?:20',
                    'remark' => 'string?:1000',
                ],
                children: [
                    'teachers' => new Child(ClassTeacher::class, 'teachers', [
                        'staff_member_id' => 'ref:staff-members',
                        'hours' => 'decimal?:6,2',
                    ]),
                ],
                rules: ['grade' => ['between:0,12'], 'student_count' => ['between:0,200']],
            ),
            'resources' => new Definition(
                PlanResource::class, Scope::Plan, read: ['planning.read_school'], write: ['planning.write'],
                fields: [
                    'staffing_plan_id' => 'ref:staffing-plans',
                    'code' => 'string:40',
                    'name' => 'string:120',
                    'unit' => 'enum:'.Unit::class,
                    'is_calculated' => 'boolean:0',
                    'is_cantonal' => 'boolean:0',
                    'budget' => 'decimal?:10,2',
                    'sort_order' => 'integer:0',
                ],
                readOnly: ['is_calculated'],
            ),
            'assignments' => new Definition(
                Assignment::class, Scope::Plan, read: ['planning.read_school'], write: ['planning.write'],
                fields: [
                    'staffing_plan_id' => 'ref:staffing-plans',
                    'assignment_group' => 'enum:'.AssignmentGroup::class,
                    'category' => 'string?:80',
                    'name' => 'string?:120',
                    'class_id' => 'ref?:classes',
                    'subject_id' => 'ref?:subjects',
                    'level' => 'string?:40',
                    'unit' => 'enum:'.Unit::class,
                    'student_lessons' => 'decimal?:6,2',
                    'teacher_amount' => 'decimal?:6,2',
                    'is_half_class' => 'boolean:0',
                    'is_first_semester' => 'boolean:1',
                    'is_second_semester' => 'boolean:1',
                    'hours_factor' => 'decimal?:6,2',
                    'is_additional' => 'boolean:0',
                    'employment_type' => 'enum?:'.EmploymentType::class,
                    'resource_id' => 'ref:resources',
                    'remark' => 'string?:1000',
                ],
                children: [
                    'allocations' => new Child(AssignmentAllocation::class, 'allocations', [
                        'staff_member_id' => 'ref:staff-members',
                        'amount' => 'decimal:6,2',
                    ]),
                ],
            ),
            'job-duties' => new Definition(
                JobDuty::class, Scope::Plan, read: ['planning.read_school'], write: ['planning.write'],
                fields: [
                    'staffing_plan_id' => 'ref:staffing-plans',
                    'name' => 'string:120',
                    'code' => 'string?:20',
                    'area' => 'enum:'.DutyArea::class,
                    'funding_type' => 'enum:'.DutyFunding::class,
                    'rule_type' => 'enum:'.DutyRule::class,
                    'hours' => 'decimal?:7,2',
                    'base_hours' => 'decimal?:7,2',
                    'base_up_to_lessons' => 'decimal?:6,2',
                    'full_from_lessons' => 'decimal?:6,2',
                    'maximum_hours' => 'decimal?:7,2',
                    'session_count' => 'integer?',
                    'attendance_hours' => 'decimal?:6,2',
                    'preparation_hours' => 'decimal?:6,2',
                    'is_relief' => 'boolean:0',
                    'is_office' => 'boolean:0',
                    'is_custodianship' => 'boolean:0',
                    'is_compensated' => 'boolean:0',
                    'target_hours' => 'decimal?:7,2',
                    'resource_id' => 'ref?:resources',
                    'description' => 'string?:1000',
                    'remark' => 'string?:1000',
                ],
                children: [
                    'participants' => new Child(JobDutyParticipant::class, 'participants', [
                        'staff_member_id' => 'ref:staff-members',
                        'hours_override' => 'decimal?:7,2',
                    ]),
                ],
            ),
            'care-offerings' => new Definition(
                CareOffering::class, Scope::Plan, read: ['care.read_school'], write: ['care.write'],
                fields: [
                    'staffing_plan_id' => 'ref:staffing-plans',
                    'name' => 'string:80',
                    'weekday' => 'integer',
                    'starts_at_time' => 'time',
                    'ends_at_time' => 'time',
                    'child_count' => 'integer:0',
                ],
                rules: ['weekday' => ['between:1,7'], 'ends_at_time' => ['after:starts_at_time'], 'child_count' => ['between:0,1000']],
            ),
            'mid-year-changes' => new Definition(
                MidYearChange::class, Scope::Plan, read: ['planning.read_school'], write: ['changes.write'],
                fields: [
                    'staffing_plan_id' => 'ref:staffing-plans',
                    'class_id' => 'ref?:classes',
                    'change_type' => 'string:80',
                    'reason' => 'string:500',
                    'weekly_lessons' => 'decimal:6,2',
                    'funding' => 'enum:'.Funding::class,
                    'staff_member_id' => 'ref?:staff-members',
                    'starts_on' => 'date',
                    'status' => 'enum:'.ChangeStatus::class,
                ],
            ),
            'releases' => new Definition(
                Release::class, Scope::Member, read: ['planning.read_school'], write: ['releases.write', 'releases.employ'],
                fields: [
                    'staff_member_id' => 'ref:staff-members',
                    'status' => 'enum:'.ReleaseStatus::class,
                    'snapshot' => 'json',
                    'released_at' => 'timestamp',
                    'released_by_id' => 'uuid',
                    'employed_at' => 'timestamp?',
                    'employed_by_id' => 'uuid?',
                    'changed_at' => 'timestamp?',
                    'changed_fingerprint' => 'string?:64',
                    'acknowledged_at' => 'timestamp?',
                    'remark' => 'string?:1000',
                    'administration_note' => 'string?:1000',
                ],
                readOnly: ['*'],
            ),
            'survey-questions' => new Definition(
                SurveyQuestion::class, Scope::Plan, read: ['surveys.manage'], write: ['surveys.manage'],
                fields: [
                    'staffing_plan_id' => 'ref:staffing-plans',
                    'question' => 'string:300',
                    'sort_order' => 'integer:0',
                    'is_active' => 'boolean:1',
                ],
            ),
            'workload-surveys' => new Definition(
                WorkloadSurvey::class, Scope::Member, read: ['surveys.manage'], write: ['surveys.manage'],
                fields: [
                    'staff_member_id' => 'ref:staff-members',
                    'status' => 'enum:'.SurveyStatus::class,
                    'continuation' => 'enum?:'.Continuation::class,
                    'desired_workload_percent' => 'decimal?:5,2',
                    'desired_lessons' => 'decimal?:6,2',
                    'levels' => 'string?:200',
                    'subjects_wish' => 'string?:300',
                    'class_teacher_wish' => 'enum?:'.ClassTeacherWish::class,
                    'wishes' => 'string?:1000',
                    'blocked_times' => 'string?:500',
                    'free_days' => 'string?:500',
                    'remark' => 'string?:1000',
                    'invited_at' => 'timestamp?',
                    'reminded_at' => 'timestamp?',
                    'submitted_at' => 'timestamp?',
                ],
                children: [
                    'answers' => new Child(WorkloadSurveyAnswer::class, 'answers', [
                        'survey_question_id' => 'ref:survey-questions',
                        'answer' => 'string:1000',
                    ]),
                ],
                readOnly: ['status', 'invited_at', 'reminded_at', 'submitted_at'],
            ),
            'absences' => new Definition(
                Absence::class, Scope::Member, read: ['absences.read'], write: ['absences.write'],
                fields: [
                    'staff_member_id' => 'ref:staff-members',
                    'reason' => 'enum:'.AbsenceReason::class,
                    'valid_from' => 'date',
                    'valid_until' => 'date',
                    'weekly_lessons' => 'decimal:6,2',
                    'substitute_id' => 'ref?:staff-members',
                    'funding' => 'enum:'.Funding::class,
                    'status' => 'enum:'.AbsenceStatus::class,
                ],
                children: [
                    'reports' => new Child(AbsenceReport::class, 'reports', [
                        'held_on' => 'date',
                        'lessons' => 'decimal:4,1',
                    ]),
                ],
                rules: ['valid_until' => ['after_or_equal:valid_from']],
            ),
            'staff-reviews' => new Definition(
                StaffReview::class, Scope::Person, read: ['dossier.read', 'dossier.employment'], write: ['dossier.write'],
                fields: [
                    'user_id' => 'ref:people',
                    'school_id' => 'ref:schools',
                    'review_type' => 'enum:'.ReviewType::class,
                    'held_on' => 'date',
                    'status' => 'enum:'.ReviewStatus::class,
                    'preparation' => 'text?',
                    'result' => 'text?',
                    'is_shared' => 'boolean:0',
                    'is_shared_with_administration' => 'boolean:0',
                    'lead_user_id' => 'ref?:people',
                ],
            ),
            'dossier-entries' => new Definition(
                DossierEntry::class, Scope::Person, read: ['dossier.read', 'dossier.employment'], write: ['dossier.write', 'dossier.employment'],
                fields: [
                    'user_id' => 'ref:people',
                    'school_id' => 'ref:schools',
                    'dossier_category_id' => 'ref:dossier-categories',
                    'title' => 'string:120',
                    'entry_on' => 'date',
                    'note' => 'text?',
                    'document_uri' => 'string?:500',
                    'is_shared' => 'boolean:0',
                    'is_shared_with_administration' => 'boolean:0',
                    'staff_review_id' => 'ref?:staff-reviews',
                ],
            ),
        ];
    }

    public static function get(string $slug): Definition
    {
        return self::all()[$slug] ?? abort(404);
    }

    /** @param  class-string  $model */
    public static function slugOf(string $model): string
    {
        foreach (self::all() as $slug => $definition) {
            if ($definition->model === $model) {
                return $slug;
            }
        }

        throw new \LogicException("Keine Ressource für {$model}.");
    }
}
