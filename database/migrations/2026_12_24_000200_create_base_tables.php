<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Schulen, Schuljahre, kantonale Vorgaben, Fächer, Lektionentafeln, Stellenplan und Fristen (KONZEPT-STAFFING §6, Grundlagen).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->string('name', 120);
            $t->string('short_name', 20)->nullable();
            $t->string('school_level', 30);
            $t->uuid('platform_id')->nullable();
            $this->audit($t);
            $t->unique(['organization_id', 'name']);
            $t->unique(['organization_id', 'platform_id']);
        });
        StrictSchema::harden('schools', [
            'schools_name_check' => 'length("name") between 1 and 120',
            'schools_short_name_check' => 'length("short_name") <= 20',
            'schools_school_level_check' => '"school_level" in (\'kindergarten\', \'primary\', \'secondary\')',
        ]);

        Schema::create('school_assignments', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $this->audit($t);
            $t->unique(['user_id', 'school_id']);
            $t->index('organization_id');
            $t->index('school_id');
        });
        StrictSchema::harden('school_assignments');

        Schema::create('school_years', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->string('name', 9);
            $t->date('starts_on');
            $t->date('ends_on');
            $t->uuid('platform_id')->nullable();
            $this->audit($t);
            $t->unique(['organization_id', 'name']);
            $t->unique(['organization_id', 'platform_id']);
        });
        StrictSchema::harden('school_years', [
            'school_years_name_check' => 'length("name") between 1 and 9',
            'school_years_period_rule' => '"ends_on" > "starts_on"',
        ]);

        Schema::create('planning_parameters', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('school_year_id')->constrained('school_years')->restrictOnDelete();
            $t->string('school_level', 30);
            $t->string('canton', 2);
            $t->integer('reference_year');
            $t->decimal('hours_per_annual_lesson', 6, 2);
            $t->decimal('induction_hours_per_lesson', 6, 2);
            $t->decimal('class_teacher_hours', 6, 2);
            $t->decimal('school_allowance_hours', 6, 2);
            $t->decimal('collaboration_allowance_hours', 6, 2);
            $t->decimal('training_allowance_hours', 6, 2);
            $t->decimal('gross_annual_hours', 7, 2);
            $t->decimal('full_time_hours', 7, 2);
            $t->decimal('minimum_workload_percent', 5, 2);
            $t->decimal('maximum_workload_percent', 5, 2);
            $t->decimal('minimum_teaching_share_percent', 5, 2);
            $t->decimal('class_teacher_minimum_lessons', 5, 2);
            $t->decimal('custodian_maximum_hours', 6, 2);
            $t->decimal('lessons_per_fte', 6, 2);
            $t->decimal('base_value', 10, 4);
            $t->decimal('correction_factor', 8, 4);
            $t->decimal('principal_base_fte', 6, 4);
            $t->decimal('principal_per_fte', 6, 4);
            $t->decimal('principal_large_per_25_fte', 6, 4);
            $t->decimal('design_pool_per_fte', 6, 4);
            $t->decimal('coordination_per_fte', 6, 4);
            $t->decimal('therapy_max_per_100_students', 6, 4);
            $t->decimal('gsl_first_year_lessons', 6, 3);
            $t->decimal('gsl_following_year_lessons', 6, 3);
            $t->decimal('substitute_pool_maximum_weeks', 5, 2);
            $t->decimal('care_ratio', 5, 2);
            $t->decimal('care_minimum_staff', 5, 2);
            $t->decimal('school_weeks', 5, 2);
            $t->decimal('care_annual_hours', 7, 2);
            $t->json('maximum_class_sizes');
            $t->string('source', 500)->nullable();
            $t->boolean('is_verified')->default(false);
            $this->audit($t);
            $t->unique(['organization_id', 'school_year_id', 'school_level'], 'planning_parameters_scope_unique');
            $t->index('school_year_id');
        });
        StrictSchema::harden('planning_parameters', [
            'planning_parameters_school_level_check' => '"school_level" in (\'kindergarten\', \'primary\', \'secondary\')',
            'planning_parameters_canton_check' => 'length("canton") between 1 and 2',
            'planning_parameters_source_check' => 'length("source") <= 500',
            'planning_parameters_is_verified_check' => '"is_verified" in (0, 1)',
            'planning_parameters_year_rule' => '"reference_year" between 2000 and 2100',
        ]);

        Schema::create('planning_parameter_age_bands', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('planning_parameter_id')->constrained('planning_parameters')->cascadeOnDelete();
            $t->integer('maximum_age');
            $t->decimal('net_hours', 7, 2);
            $t->integer('vacation_days');
            $this->audit($t);
            $t->unique(['planning_parameter_id', 'maximum_age'], 'planning_parameter_age_bands_scope_unique');
            $t->index('organization_id');
        });
        StrictSchema::harden('planning_parameter_age_bands');

        Schema::create('subjects', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->string('code', 10);
            $t->string('name', 80);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $this->audit($t);
            $t->unique(['organization_id', 'code']);
        });
        StrictSchema::harden('subjects', [
            'subjects_code_check' => 'length("code") between 1 and 10',
            'subjects_name_check' => 'length("name") between 1 and 80',
            'subjects_is_active_check' => '"is_active" in (0, 1)',
        ]);

        Schema::create('lesson_tables', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('school_year_id')->constrained('school_years')->restrictOnDelete();
            $t->string('code', 10);
            $t->string('name', 80);
            $t->decimal('fte', 8, 4);
            $t->decimal('class_lessons', 6, 2);
            $t->string('compulsory_lessons', 20)->nullable();
            $t->decimal('municipal_lessons', 6, 2)->default(0);
            $t->string('remark', 300)->nullable();
            $this->audit($t);
            $t->unique(['organization_id', 'school_year_id', 'code']);
            $t->index('school_year_id');
        });
        StrictSchema::harden('lesson_tables', [
            'lesson_tables_code_check' => 'length("code") between 1 and 10',
            'lesson_tables_name_check' => 'length("name") between 1 and 80',
            'lesson_tables_compulsory_lessons_check' => 'length("compulsory_lessons") <= 20',
            'lesson_tables_remark_check' => 'length("remark") <= 300',
        ]);

        Schema::create('lesson_table_subjects', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('lesson_table_id')->constrained('lesson_tables')->cascadeOnDelete();
            $t->foreignUuid('subject_id')->constrained('subjects')->restrictOnDelete();
            $t->decimal('weekly_lessons', 6, 2);
            $t->boolean('is_half_class')->default(false);
            $this->audit($t);
            $t->unique(['lesson_table_id', 'subject_id']);
            $t->index('organization_id');
            $t->index('subject_id');
        });
        StrictSchema::harden('lesson_table_subjects', [
            'lesson_table_subjects_is_half_class_check' => '"is_half_class" in (0, 1)',
        ]);

        Schema::create('staffing_plans', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('school_id')->constrained('schools')->restrictOnDelete();
            $t->foreignUuid('school_year_id')->constrained('school_years')->restrictOnDelete();
            $t->integer('student_count')->default(0);
            $t->decimal('social_index', 6, 2);
            $t->integer('gsl_first_year_count')->default(0);
            $t->integer('gsl_following_year_count')->default(0);
            $t->decimal('therapy_fte', 8, 4)->default(0);
            $t->string('status', 30);
            $t->boolean('is_budget_locked')->default(false);
            $t->boolean('is_care_released')->default(false);
            $this->audit($t);
            $t->unique(['school_id', 'school_year_id']);
            $t->index('organization_id');
            $t->index('school_year_id');
        });
        StrictSchema::harden('staffing_plans', [
            'staffing_plans_status_check' => '"status" in (\'planning\', \'reported\', \'approved\')',
            'staffing_plans_is_budget_locked_check' => '"is_budget_locked" in (0, 1)',
            'staffing_plans_is_care_released_check' => '"is_care_released" in (0, 1)',
            'staffing_plans_counts_rule' => '"student_count" >= 0 and "gsl_first_year_count" >= 0 and "gsl_following_year_count" >= 0',
        ]);

        Schema::create('deadlines', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('school_year_id')->constrained('school_years')->restrictOnDelete();
            $t->date('due_on');
            $t->string('title', 200);
            $t->string('responsible_role', 80);
            $t->string('law_reference', 40)->nullable();
            $t->boolean('is_done')->default(false);
            $this->audit($t);
            $t->index('organization_id');
            $t->index('school_year_id');
        });
        StrictSchema::harden('deadlines', [
            'deadlines_title_check' => 'length("title") between 1 and 200',
            'deadlines_responsible_role_check' => 'length("responsible_role") between 1 and 80',
            'deadlines_law_reference_check' => 'length("law_reference") <= 40',
            'deadlines_is_done_check' => '"is_done" in (0, 1)',
        ]);
    }

    public function down(): void
    {
        foreach (['deadlines', 'staffing_plans', 'lesson_table_subjects', 'lesson_tables', 'subjects', 'planning_parameter_age_bands', 'planning_parameters', 'school_years', 'school_assignments', 'schools'] as $table) {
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
