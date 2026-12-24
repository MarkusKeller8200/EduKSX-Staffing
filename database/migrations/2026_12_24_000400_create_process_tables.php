<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Pensenumfrage, Stellvertretungen, Mutationen, Gespräche und Personaldossier. Gründe eines Ausfalls nur als Kategorie, nie eine Diagnose.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workload_surveys', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $t->string('status', 30);
            $t->string('continuation', 30)->nullable();
            $t->decimal('desired_workload_percent', 5, 2)->nullable();
            $t->decimal('desired_lessons', 6, 2)->nullable();
            $t->string('levels', 200)->nullable();
            $t->string('subjects_wish', 300)->nullable();
            $t->string('class_teacher_wish', 30)->nullable();
            $t->string('wishes', 1000)->nullable();
            $t->string('blocked_times', 500)->nullable();
            $t->string('free_days', 500)->nullable();
            $t->string('remark', 1000)->nullable();
            $t->timestampTz('invited_at')->nullable();
            $t->timestampTz('reminded_at')->nullable();
            $t->timestampTz('submitted_at')->nullable();
            $this->audit($t);
            $t->unique(['staff_member_id']);
            $t->index('organization_id');
        });
        StrictSchema::harden('workload_surveys', [
            'workload_surveys_status_check' => '"status" in (\'invited\', \'in_progress\', \'submitted\', \'applied\')',
            'workload_surveys_continuation_check' => '"continuation" is null or "continuation" in (\'yes\', \'no\', \'open\')',
            'workload_surveys_levels_check' => 'length("levels") <= 200',
            'workload_surveys_subjects_wish_check' => 'length("subjects_wish") <= 300',
            'workload_surveys_class_teacher_wish_check' => '"class_teacher_wish" is null or "class_teacher_wish" in (\'yes\', \'no\', \'any\')',
            'workload_surveys_wishes_check' => 'length("wishes") <= 1000',
            'workload_surveys_blocked_times_check' => 'length("blocked_times") <= 500',
            'workload_surveys_free_days_check' => 'length("free_days") <= 500',
            'workload_surveys_remark_check' => 'length("remark") <= 1000',
        ]);

        Schema::create('absences', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('staff_member_id')->constrained('staff_members')->restrictOnDelete();
            $t->string('reason', 30);
            $t->date('valid_from');
            $t->date('valid_until');
            $t->decimal('weekly_lessons', 6, 2);
            $t->foreignUuid('substitute_id')->nullable()->constrained('staff_members')->restrictOnDelete();
            $t->string('funding', 30);
            $t->string('status', 30);
            $this->audit($t);
            $t->timestampTz('deleted_at')->nullable();
            $t->uuid('deleted_by_id')->nullable();
            $t->index('organization_id');
            $t->index('staff_member_id');
            $t->index('substitute_id');
        });
        StrictSchema::harden('absences', [
            'absences_reason_check' => '"reason" in (\'illness\', \'accident\', \'training\', \'maternity\', \'leave\', \'military_service\', \'other\')',
            'absences_funding_check' => '"funding" in (\'short_term\', \'design_pool\', \'position_pool\', \'municipal\', \'other\')',
            'absences_status_check' => '"status" in (\'recorded\', \'planned\', \'signed\', \'forwarded\', \'reported\', \'closed\')',
            'absences_period_rule' => '"valid_until" >= "valid_from"',
        ]);

        Schema::create('absence_reports', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('absence_id')->constrained('absences')->cascadeOnDelete();
            $t->date('held_on');
            $t->decimal('lessons', 4, 1);
            $this->audit($t);
            $t->unique(['absence_id', 'held_on']);
            $t->index('organization_id');
        });
        StrictSchema::harden('absence_reports');

        Schema::create('mid_year_changes', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('staffing_plan_id')->constrained('staffing_plans')->restrictOnDelete();
            $t->foreignUuid('class_id')->nullable()->constrained('classes')->restrictOnDelete();
            $t->string('change_type', 80);
            $t->string('reason', 500);
            $t->decimal('weekly_lessons', 6, 2);
            $t->string('funding', 30);
            $t->foreignUuid('staff_member_id')->nullable()->constrained('staff_members')->restrictOnDelete();
            $t->date('starts_on');
            $t->string('status', 30);
            $this->audit($t);
            $t->timestampTz('deleted_at')->nullable();
            $t->uuid('deleted_by_id')->nullable();
            $t->index('organization_id');
            $t->index('staffing_plan_id');
            $t->index('class_id');
            $t->index('staff_member_id');
        });
        StrictSchema::harden('mid_year_changes', [
            'mid_year_changes_change_type_check' => 'length("change_type") between 1 and 80',
            'mid_year_changes_reason_check' => 'length("reason") between 1 and 500',
            'mid_year_changes_funding_check' => '"funding" in (\'short_term\', \'design_pool\', \'position_pool\', \'municipal\', \'other\')',
            'mid_year_changes_status_check' => '"status" in (\'recorded\', \'requested\', \'approved\', \'rejected\')',
        ]);

        Schema::create('staff_reviews', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignUuid('school_id')->constrained('schools')->restrictOnDelete();
            $t->string('review_type', 30);
            $t->date('held_on');
            $t->string('status', 30);
            $t->text('preparation')->nullable();
            $t->text('result')->nullable();
            $t->boolean('is_shared')->default(false);
            $t->boolean('is_shared_with_administration')->default(false);
            $t->foreignUuid('lead_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $this->audit($t);
            $t->timestampTz('deleted_at')->nullable();
            $t->uuid('deleted_by_id')->nullable();
            $t->index('organization_id');
            $t->index('user_id');
            $t->index('school_id');
            $t->index('lead_user_id');
        });
        StrictSchema::harden('staff_reviews', [
            'staff_reviews_review_type_check' => '"review_type" in (\'appraisal\', \'annual_talk\', \'probation_interim\', \'probation_final\', \'classroom_visit\', \'therapy_visit\', \'talk\')',
            'staff_reviews_status_check' => '"status" in (\'planned\', \'form_prepared\', \'held\', \'documented\')',
            'staff_reviews_is_shared_check' => '"is_shared" in (0, 1)',
            'staff_reviews_is_shared_with_administration_check' => '"is_shared_with_administration" in (0, 1)',
        ]);

        Schema::create('dossier_categories', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->string('name', 80);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_employment')->default(false);
            $t->integer('retention_years')->nullable();
            $this->audit($t);
            $t->unique(['organization_id', 'name']);
        });
        StrictSchema::harden('dossier_categories', [
            'dossier_categories_name_check' => 'length("name") between 1 and 80',
            'dossier_categories_is_employment_check' => '"is_employment" in (0, 1)',
        ]);

        Schema::create('dossier_templates', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('dossier_category_id')->constrained('dossier_categories')->cascadeOnDelete();
            $t->string('title', 120);
            $this->audit($t);
            $t->unique(['dossier_category_id', 'title']);
            $t->index('organization_id');
        });
        StrictSchema::harden('dossier_templates', [
            'dossier_templates_title_check' => 'length("title") between 1 and 120',
        ]);

        Schema::create('dossier_entries', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignUuid('school_id')->constrained('schools')->restrictOnDelete();
            $t->foreignUuid('dossier_category_id')->constrained('dossier_categories')->restrictOnDelete();
            $t->string('title', 120);
            $t->date('entry_on');
            $t->text('note')->nullable();
            $t->string('document_uri', 500)->nullable();
            $t->boolean('is_shared')->default(false);
            $t->boolean('is_shared_with_administration')->default(false);
            $t->foreignUuid('staff_review_id')->nullable()->constrained('staff_reviews')->restrictOnDelete();
            $this->audit($t);
            $t->timestampTz('deleted_at')->nullable();
            $t->uuid('deleted_by_id')->nullable();
            $t->index('organization_id');
            $t->index('user_id');
            $t->index('school_id');
            $t->index('dossier_category_id');
            $t->index('staff_review_id');
        });
        StrictSchema::harden('dossier_entries', [
            'dossier_entries_title_check' => 'length("title") between 1 and 120',
            'dossier_entries_document_uri_check' => 'length("document_uri") <= 500',
            'dossier_entries_is_shared_check' => '"is_shared" in (0, 1)',
            'dossier_entries_is_shared_with_administration_check' => '"is_shared_with_administration" in (0, 1)',
        ]);

        // Ereignisse für connect: nur Kennungen, Zustellung über den Zeitplan sobald ein Empfänger besteht
        Schema::create('outbox_events', function (Blueprint $t) {
            $t->id();
            $t->uuid('event_id')->unique();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->string('type', 80);
            $t->json('payload');
            $t->timestampTz('occurred_at');
            $t->timestampTz('delivered_at')->nullable();
            $t->index('organization_id');
            $t->index(['delivered_at', 'occurred_at']);
        });
        StrictSchema::harden('outbox_events');
    }

    public function down(): void
    {
        foreach (['outbox_events', 'dossier_entries', 'dossier_templates', 'dossier_categories', 'staff_reviews', 'mid_year_changes', 'absence_reports', 'absences', 'workload_surveys'] as $table) {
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
