<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Eigene Fragen in der Pensenumfrage (ST-H5) und Schülerzahl nach dem Stichtag (ST-Z10).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staffing_plans', function (Blueprint $t) {
            $t->integer('updated_student_count')->nullable();
        });

        Schema::create('survey_questions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('staffing_plan_id')->constrained('staffing_plans')->restrictOnDelete();
            $t->string('question', 300);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $this->audit($t);
            $t->index('organization_id');
            $t->index('staffing_plan_id');
        });
        StrictSchema::harden('survey_questions', [
            'survey_questions_question_check' => 'length("question") between 1 and 300',
            'survey_questions_is_active_check' => '"is_active" in (0, 1)',
        ]);

        Schema::create('workload_survey_answers', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->foreignUuid('workload_survey_id')->constrained('workload_surveys')->cascadeOnDelete();
            $t->foreignUuid('survey_question_id')->constrained('survey_questions')->restrictOnDelete();
            $t->string('answer', 1000);
            $this->audit($t);
            $t->unique(['workload_survey_id', 'survey_question_id'], 'workload_survey_answers_scope_unique');
            $t->index('organization_id');
            $t->index('survey_question_id');
        });
        StrictSchema::harden('workload_survey_answers', [
            'workload_survey_answers_answer_check' => 'length("answer") between 1 and 1000',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('workload_survey_answers');
        Schema::dropIfExists('survey_questions');
        Schema::table('staffing_plans', function (Blueprint $t) {
            $t->dropColumn('updated_student_count');
        });
    }

    private function audit(Blueprint $t): void
    {
        $t->integer('lock_version')->default(1);
        $t->uuid('created_by_id')->nullable();
        $t->uuid('updated_by_id')->nullable();
        $t->timestampsTz();
    }
};
