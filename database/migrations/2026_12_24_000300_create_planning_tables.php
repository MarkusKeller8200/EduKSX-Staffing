<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Personen, Klassen, Ressourcen, Einsätze, Berufsauftrag und Freigaben einer Planung. Mengen und Stunden sind Dezimalzahlen, nie float.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_members', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('staffing_plan_id')->constrained('staffing_plans')->restrictOnDelete();
            $t->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $t->string('staff_type', 30);
            $t->string('employment_type', 30);
            $t->date('birth_on')->nullable();
            $t->decimal('agreed_workload_percent', 5, 2)->nullable();
            $t->decimal('previous_workload_percent', 5, 2)->nullable();
            $t->boolean('is_in_induction')->default(false);
            $t->boolean('is_new')->default(false);
            $t->boolean('is_career_changer')->default(false);
            $t->date('entry_on')->nullable();
            $t->date('exit_on')->nullable();
            $t->string('remark', 1000)->nullable();
            $t->string('workload_remark', 1000)->nullable();
            $this->audit($t);
            $t->timestampTz('deleted_at')->nullable();
            $t->uuid('deleted_by_id')->nullable();
            $t->index('organization_id');
            $t->index('staffing_plan_id');
            $t->index('user_id');
        });
        StrictSchema::harden('staff_members', [
            'staff_members_staff_type_check' => '"staff_type" in (\'teacher\', \'special_needs_teacher\', \'gsl_teacher\', \'therapist\', \'principal\', \'assistant\', \'carer\', \'administration\', \'substitute\', \'other\')',
            'staff_members_employment_type_check' => '"employment_type" in (\'cantonal\', \'municipal\', \'other\')',
            'staff_members_is_in_induction_check' => '"is_in_induction" in (0, 1)',
            'staff_members_is_new_check' => '"is_new" in (0, 1)',
            'staff_members_is_career_changer_check' => '"is_career_changer" in (0, 1)',
            'staff_members_remark_check' => 'length("remark") <= 1000',
            'staff_members_workload_remark_check' => 'length("workload_remark") <= 1000',
        ]);
        // eindeutig nur ausserhalb des Papierkorbs
        DB::statement('create unique index "staff_members_staffing_plan_id_user_id_unique" on "staff_members" ("staffing_plan_id", "user_id") where "deleted_at" is null');

        Schema::create('staff_member_subjects', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $t->foreignUuid('subject_id')->constrained('subjects')->restrictOnDelete();
            $this->audit($t);
            $t->unique(['staff_member_id', 'subject_id']);
            $t->index('organization_id');
            $t->index('subject_id');
        });
        StrictSchema::harden('staff_member_subjects');

        Schema::create('staffing_plan_coordinations', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('staffing_plan_id')->constrained('staffing_plans')->cascadeOnDelete();
            $t->foreignUuid('staff_member_id')->constrained('staff_members')->restrictOnDelete();
            $t->decimal('fte', 8, 4);
            $this->audit($t);
            $t->unique(['staffing_plan_id', 'staff_member_id'], 'staffing_plan_coordinations_scope_unique');
            $t->index('organization_id');
            $t->index('staff_member_id');
        });
        StrictSchema::harden('staffing_plan_coordinations');

        Schema::create('classes', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('staffing_plan_id')->constrained('staffing_plans')->restrictOnDelete();
            $t->string('code', 20);
            $t->integer('grade');
            $t->string('track', 5)->nullable();
            $t->foreignUuid('lesson_table_id')->constrained('lesson_tables')->restrictOnDelete();
            $t->integer('student_count')->default(0);
            $t->string('previous_code', 20)->nullable();
            $t->string('remark', 1000)->nullable();
            $this->audit($t);
            $t->timestampTz('deleted_at')->nullable();
            $t->uuid('deleted_by_id')->nullable();
            $t->index('organization_id');
            $t->index('staffing_plan_id');
            $t->index('lesson_table_id');
        });
        StrictSchema::harden('classes', [
            'classes_code_check' => 'length("code") between 1 and 20',
            'classes_track_check' => 'length("track") <= 5',
            'classes_previous_code_check' => 'length("previous_code") <= 20',
            'classes_remark_check' => 'length("remark") <= 1000',
            'classes_count_rule' => '"student_count" between 0 and 200',
            'classes_grade_rule' => '"grade" between 0 and 12',
        ]);
        // eindeutig nur ausserhalb des Papierkorbs
        DB::statement('create unique index "classes_staffing_plan_id_code_unique" on "classes" ("staffing_plan_id", "code") where "deleted_at" is null');

        Schema::create('class_teachers', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('class_id')->constrained('classes')->cascadeOnDelete();
            $t->foreignUuid('staff_member_id')->constrained('staff_members')->restrictOnDelete();
            $t->decimal('hours', 6, 2)->nullable();
            $this->audit($t);
            $t->unique(['class_id', 'staff_member_id']);
            $t->index('organization_id');
            $t->index('staff_member_id');
        });
        StrictSchema::harden('class_teachers');

        Schema::create('resources', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('staffing_plan_id')->constrained('staffing_plans')->restrictOnDelete();
            $t->string('code', 40);
            $t->string('name', 120);
            $t->string('unit', 30);
            $t->boolean('is_calculated')->default(false);
            $t->boolean('is_cantonal')->default(false);
            $t->decimal('budget', 10, 2)->nullable();
            $t->integer('sort_order')->default(0);
            $this->audit($t);
            $t->unique(['staffing_plan_id', 'code']);
            $t->index('organization_id');
        });
        StrictSchema::harden('resources', [
            'resources_code_check' => 'length("code") between 1 and 40',
            'resources_name_check' => 'length("name") between 1 and 120',
            'resources_unit_check' => '"unit" in (\'weekly_lessons\', \'percent\', \'weekly_hours\', \'hours\', \'fte\')',
            'resources_is_calculated_check' => '"is_calculated" in (0, 1)',
            'resources_is_cantonal_check' => '"is_cantonal" in (0, 1)',
        ]);

        Schema::create('assignments', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('staffing_plan_id')->constrained('staffing_plans')->restrictOnDelete();
            $t->string('assignment_group', 30);
            $t->string('category', 80)->nullable();
            $t->string('name', 120)->nullable();
            $t->foreignUuid('class_id')->nullable()->constrained('classes')->restrictOnDelete();
            $t->foreignUuid('subject_id')->nullable()->constrained('subjects')->restrictOnDelete();
            $t->string('level', 40)->nullable();
            $t->string('unit', 30);
            $t->decimal('student_lessons', 6, 2)->nullable();
            $t->decimal('teacher_amount', 6, 2)->nullable();
            $t->boolean('is_half_class')->default(false);
            $t->boolean('is_first_semester')->default(true);
            $t->boolean('is_second_semester')->default(true);
            $t->decimal('hours_factor', 6, 2)->nullable();
            $t->boolean('is_additional')->default(false);
            $t->string('employment_type', 30)->nullable();
            $t->foreignUuid('resource_id')->constrained('resources')->restrictOnDelete();
            $t->string('remark', 1000)->nullable();
            $this->audit($t);
            $t->timestampTz('deleted_at')->nullable();
            $t->uuid('deleted_by_id')->nullable();
            $t->index('organization_id');
            $t->index('staffing_plan_id');
            $t->index('class_id');
            $t->index('subject_id');
            $t->index('resource_id');
        });
        StrictSchema::harden('assignments', [
            'assignments_assignment_group_check' => '"assignment_group" in (\'class_lesson\', \'other_lesson\', \'special_needs\', \'position\')',
            'assignments_category_check' => 'length("category") <= 80',
            'assignments_name_check' => 'length("name") <= 120',
            'assignments_level_check' => 'length("level") <= 40',
            'assignments_unit_check' => '"unit" in (\'weekly_lessons\', \'percent\', \'weekly_hours\', \'hours\', \'fte\')',
            'assignments_is_half_class_check' => '"is_half_class" in (0, 1)',
            'assignments_is_first_semester_check' => '"is_first_semester" in (0, 1)',
            'assignments_is_second_semester_check' => '"is_second_semester" in (0, 1)',
            'assignments_is_additional_check' => '"is_additional" in (0, 1)',
            'assignments_employment_type_check' => '"employment_type" is null or "employment_type" in (\'cantonal\', \'municipal\', \'other\')',
            'assignments_remark_check' => 'length("remark") <= 1000',
            'assignments_class_rule' => '"assignment_group" <> \'class_lesson\' or "class_id" is not null',
            'assignments_semester_rule' => '"is_first_semester" or "is_second_semester"',
            'assignments_unit_group_rule' => '"unit" in (\'weekly_lessons\', \'percent\', \'weekly_hours\')',
        ]);

        Schema::create('assignment_allocations', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $t->foreignUuid('staff_member_id')->constrained('staff_members')->restrictOnDelete();
            $t->decimal('amount', 6, 2);
            $this->audit($t);
            $t->unique(['assignment_id', 'staff_member_id'], 'assignment_allocations_scope_unique');
            $t->index('organization_id');
            $t->index('staff_member_id');
        });
        StrictSchema::harden('assignment_allocations');

        Schema::create('job_duties', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('staffing_plan_id')->constrained('staffing_plans')->restrictOnDelete();
            $t->string('name', 120);
            $t->string('code', 20)->nullable();
            $t->string('area', 30);
            $t->string('funding_type', 30);
            $t->string('rule_type', 30);
            $t->decimal('hours', 7, 2)->nullable();
            $t->decimal('base_hours', 7, 2)->nullable();
            $t->decimal('base_up_to_lessons', 6, 2)->nullable();
            $t->decimal('full_from_lessons', 6, 2)->nullable();
            $t->decimal('maximum_hours', 7, 2)->nullable();
            $t->integer('session_count')->nullable();
            $t->decimal('attendance_hours', 6, 2)->nullable();
            $t->decimal('preparation_hours', 6, 2)->nullable();
            $t->boolean('is_relief')->default(false);
            $t->boolean('is_office')->default(false);
            $t->boolean('is_custodianship')->default(false);
            $t->boolean('is_compensated')->default(false);
            $t->decimal('target_hours', 7, 2)->nullable();
            $t->foreignUuid('resource_id')->nullable()->constrained('resources')->restrictOnDelete();
            $t->string('description', 1000)->nullable();
            $t->string('remark', 1000)->nullable();
            $this->audit($t);
            $t->timestampTz('deleted_at')->nullable();
            $t->uuid('deleted_by_id')->nullable();
            $t->index('organization_id');
            $t->index('staffing_plan_id');
            $t->index('resource_id');
        });
        StrictSchema::harden('job_duties', [
            'job_duties_name_check' => 'length("name") between 1 and 120',
            'job_duties_code_check' => 'length("code") <= 20',
            'job_duties_area_check' => '"area" in (\'school\', \'collaboration\', \'training\', \'flex\')',
            'job_duties_funding_type_check' => '"funding_type" in (\'allowance\', \'additional\')',
            'job_duties_rule_type_check' => '"rule_type" in (\'fixed\', \'linear\')',
            'job_duties_is_relief_check' => '"is_relief" in (0, 1)',
            'job_duties_is_office_check' => '"is_office" in (0, 1)',
            'job_duties_is_custodianship_check' => '"is_custodianship" in (0, 1)',
            'job_duties_is_compensated_check' => '"is_compensated" in (0, 1)',
            'job_duties_description_check' => 'length("description") <= 1000',
            'job_duties_remark_check' => 'length("remark") <= 1000',
        ]);

        Schema::create('job_duty_participants', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('job_duty_id')->constrained('job_duties')->cascadeOnDelete();
            $t->foreignUuid('staff_member_id')->constrained('staff_members')->restrictOnDelete();
            $t->decimal('hours_override', 7, 2)->nullable();
            $this->audit($t);
            $t->unique(['job_duty_id', 'staff_member_id']);
            $t->index('organization_id');
            $t->index('staff_member_id');
        });
        StrictSchema::harden('job_duty_participants');

        Schema::create('releases', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('staff_member_id')->constrained('staff_members')->restrictOnDelete();
            $t->string('status', 30);
            $t->json('snapshot');
            $t->timestampTz('released_at');
            $t->uuid('released_by_id')->index();
            $t->timestampTz('employed_at')->nullable();
            $t->uuid('employed_by_id')->nullable()->index();
            $t->timestampTz('changed_at')->nullable();
            $t->string('changed_fingerprint', 64)->nullable();
            $t->timestampTz('acknowledged_at')->nullable();
            $t->string('remark', 1000)->nullable();
            $t->string('administration_note', 1000)->nullable();
            $this->audit($t);
            $t->index('organization_id');
            $t->index('staff_member_id');
        });
        StrictSchema::harden('releases', [
            'releases_status_check' => '"status" in (\'released\', \'employed\', \'superseded\', \'withdrawn\')',
            'releases_changed_fingerprint_check' => 'length("changed_fingerprint") <= 64',
            'releases_remark_check' => 'length("remark") <= 1000',
            'releases_administration_note_check' => 'length("administration_note") <= 1000',
        ]);
        // höchstens eine geltende Freigabe je Person
        DB::statement('create unique index "releases_active_unique" on "releases" ("staff_member_id") where "status" in (\'released\', \'employed\')');

        Schema::create('care_offerings', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('staffing_plan_id')->constrained('staffing_plans')->restrictOnDelete();
            $t->string('name', 80);
            $t->integer('weekday');
            $t->string('starts_at_time', 5);
            $t->string('ends_at_time', 5);
            $t->integer('child_count')->default(0);
            $this->audit($t);
            $t->index('organization_id');
            $t->index('staffing_plan_id');
        });
        StrictSchema::harden('care_offerings', [
            'care_offerings_name_check' => 'length("name") between 1 and 80',
            'care_offerings_weekday_rule' => '"weekday" between 1 and 7',
            'care_offerings_times_rule' => '"ends_at_time" > "starts_at_time"',
            'care_offerings_children_rule' => '"child_count" >= 0',
        ]);

        // Verlauf der Planung (ST-F5): unveränderlich, lesbarer Text ohne Namen
        Schema::create('planning_events', function (Blueprint $t) {
            $t->id();
            $t->uuid('event_id')->unique();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('staffing_plan_id')->constrained()->restrictOnDelete();
            $t->uuid('staff_member_id')->nullable()->index();
            $t->uuid('actor_id')->nullable()->index();
            $t->string('event_type', 40);
            $t->string('text', 500);
            $t->timestampTz('occurred_at');
            $t->index('organization_id');
            $t->index(['staffing_plan_id', 'occurred_at']);
        });
        StrictSchema::harden('planning_events', [
            'planning_events_text_check' => 'length("text") between 1 and 500',
        ]);
    }

    public function down(): void
    {
        foreach (['planning_events', 'care_offerings', 'releases', 'job_duty_participants', 'job_duties', 'assignment_allocations', 'assignments', 'resources', 'class_teachers', 'classes', 'staffing_plan_coordinations', 'staff_member_subjects', 'staff_members'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function audit(Blueprint $t): void
    {
        $t->integer('lock_version')->default(1);
        $t->uuid('created_by_id')->nullable();
        $t->uuid('updated_by_id')->nullable();
        $t->timestampsTz();
    }
};
