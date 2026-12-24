<?php

namespace Tests\Feature;

use App\Api\Definitions;
use App\Api\OpenApi;
use App\Models\Assignment;
use App\Models\LessonTable;
use App\Models\PlanResource;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\StaffingPlan;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Einheitliche Wege der Ressourcen: anlegen, ändern mit Bearbeitungsstand, Papierkorb, Verweise, Budgetsperre. */
final class ResourceApiTest extends StaffingTestCase
{
    public function test_openapi_datei_passt_zum_code(): void
    {
        $this->assertSame(OpenApi::json(), (string) file_get_contents(base_path('openapi/staffing-v1.json')), 'Bitte ausführen: php artisan staffing:openapi');
    }

    public function test_jede_ressource_laesst_sich_lesen(): void
    {
        $leader = $this->named('Petra Leitwerk');
        foreach (Definitions::all() as $slug => $definition) {
            $this->signIn($leader);
            $response = $this->getJson("/api/v1/org/{$slug}?limit=5");
            $response->assertOk();
            foreach ($response->json('data') as $row) {
                $this->assertSame(['id', ...array_keys($definition->fields), ...array_keys($definition->children), 'lock_version'], array_keys($row), $slug);
                $this->getJson("/api/v1/org/{$slug}/{$row['id']}")->assertOk()->assertHeader('ETag', "\"{$row['id']}.{$row['lock_version']}\"");

                break;
            }
        }
    }

    public function test_klasse_anlegen_erzeugt_klassenlektionen(): void
    {
        $this->signIn($this->named('Petra Leitwerk'));
        $table = LessonTable::query()->where('code', '1')->firstOrFail();
        $id = $this->postJson('/api/v1/org/classes', ['staffing_plan_id' => $this->plan->id, 'code' => '1C', 'grade' => 1, 'track' => 'C', 'lesson_table_id' => $table->id, 'student_count' => 17])
            ->assertCreated()->assertJsonPath('lock_version', 1)->json('id');
        $this->assertSame(12, Assignment::query()->where('class_id', $id)->count());
        $this->postJson("/api/v1/org/classes/{$id}/lessons")->assertOk()->assertJsonPath('created', 0);
        $this->postJson('/api/v1/org/classes', ['staffing_plan_id' => $this->plan->id, 'code' => '1C', 'grade' => 1, 'lesson_table_id' => $table->id])
            ->assertConflict()->assertJsonPath('code', 'duplicate');
        $this->postJson('/api/v1/org/classes', ['staffing_plan_id' => $this->plan->id, 'code' => '9X', 'grade' => 99, 'lesson_table_id' => $table->id])
            ->assertUnprocessable()->assertJsonStructure(['errors' => ['grade']]);
    }

    public function test_zuteilung_aendert_den_bearbeitungsstand(): void
    {
        $this->signIn($this->named('Petra Leitwerk'));
        $lesson = $this->lesson('1A', 'Ma');
        $uri = "/api/v1/org/assignments/{$lesson->id}";
        $allocations = [['staff_member_id' => $this->member('Jonas Beispiel')->id, 'amount' => 6]];
        $this->patchJson($uri, ['allocations' => $allocations])->assertStatus(428);
        $version = $lesson->lock_version;
        $response = $this->change('PATCH', $uri, $lesson, ['allocations' => $allocations])->assertOk()->assertJsonCount(1, 'allocations');
        $this->assertGreaterThan($version, $response->json('lock_version'));
        $this->patchJson($uri, ['remark' => 'alt'], ['If-Match' => "\"{$lesson->id}.{$version}\""])->assertStatus(412);
        // unveränderte Liste ist kein neuer Stand
        $same = $this->change('PATCH', $uri, $lesson, ['allocations' => $allocations])->assertOk()->json('lock_version');
        $this->assertSame($response->json('lock_version'), $same);
        $this->change('PATCH', $uri, $lesson, ['allocations' => [...$allocations, ...$allocations]])->assertUnprocessable();
        $this->assertGreaterThan(0, DB::table('data_changes')->where('subject_type', 'assignment_allocations')->count());
    }

    public function test_verweise_nur_innerhalb_der_planung(): void
    {
        $school = School::query()->where('school_level', 'primary')->firstOrFail();
        $other = StaffingPlan::query()->create(['school_id' => $school->id, 'school_year_id' => $this->plan->school_year_id, 'student_count' => 10, 'social_index' => 100, 'therapy_fte' => 0, 'status' => 'planning']);
        $stranger = StaffMember::query()->create(['staffing_plan_id' => $other->id, 'user_id' => $this->person()->id, 'staff_type' => 'teacher', 'employment_type' => 'cantonal']);
        $this->signIn($this->named('Petra Leitwerk'));
        $lesson = $this->lesson('1A', 'D');
        $this->change('PATCH', "/api/v1/org/assignments/{$lesson->id}", $lesson, ['allocations' => [['staff_member_id' => $stranger->id, 'amount' => 1]]])
            ->assertUnprocessable()->assertJsonStructure(['errors' => ['allocations.0.staff_member_id']]);
        $this->getJson("/api/v1/org/staff-members/{$stranger->id}")->assertNotFound();
        $this->getJson("/api/v1/org/staffing-plans/{$other->id}/calculation")->assertNotFound();
        $this->postJson('/api/v1/org/classes', ['staffing_plan_id' => $other->id, 'code' => 'X', 'grade' => 1, 'lesson_table_id' => LessonTable::query()->value('id')])->assertUnprocessable();
        $this->change('PATCH', "/api/v1/org/assignments/{$lesson->id}", $lesson, ['staffing_plan_id' => $other->id])->assertUnprocessable();
    }

    public function test_person_ohne_konto_entsteht_mit_der_planung(): void
    {
        $this->signIn($this->named('Petra Leitwerk'));
        $id = $this->postJson('/api/v1/org/staff-members', ['staffing_plan_id' => $this->plan->id, 'person_name' => 'Nora Neu', 'person_short_name' => 'NNe', 'staff_type' => 'teacher', 'employment_type' => 'cantonal'])->assertCreated()->json('user_id');
        $user = User::query()->findOrFail($id);
        $this->assertNull($user->email);
        $this->assertFalse($user->hasAccount());
        $this->postJson('/api/v1/org/staff-members', ['staffing_plan_id' => $this->plan->id, 'staff_type' => 'teacher', 'employment_type' => 'cantonal'])->assertUnprocessable();
    }

    public function test_meldungen_sind_uebersetzt(): void
    {
        $this->signIn($this->named('Petra Leitwerk'));
        $body = (string) $this->postJson('/api/v1/org/classes', ['staffing_plan_id' => $this->plan->id, 'student_count' => 'viele'])->assertUnprocessable()->getContent();
        $this->assertStringContainsString('Bitte ausfüllen.', $body);
        $this->assertStringNotContainsString('validation.', $body);
        // Jede Meldung, die Laravel kennt und eine Regel des Moduls auslösen kann
        /** @var array<string, mixed> $messages */
        $messages = require lang_path('de/validation.php');
        preg_match_all("/'(after_or_equal|after|array|before_or_equal|between|boolean|confirmed|date|date_format|decimal|distinct|email|exists|gte|in|integer|json|list|lte|max|min|numeric|present|prohibited|regex|required|size|string|unique|url|uuid)[:']/", implode('', array_map(file_get_contents(...), [app_path('Api/Definition.php'), app_path('Services/RecordWriter.php'), ...(array) glob(app_path('Http/Controllers/Api/*.php'))])), $rules);
        $this->assertSame([], array_values(array_diff(array_unique($rules[1]), array_keys($messages))));
    }

    public function test_papierkorb_mit_wiederherstellung(): void
    {
        $this->signIn($this->named('Petra Leitwerk'));
        $class = SchoolClass::query()->where('code', '1A')->firstOrFail();
        $count = Assignment::query()->where('class_id', $class->id)->count();
        $this->change('DELETE', "/api/v1/org/classes/{$class->id}", $class)->assertNoContent();
        $this->assertSame(0, Assignment::query()->where('class_id', $class->id)->count());
        $this->getJson('/api/v1/org/classes?is_deleted=true')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', '1A');
        $this->assertSame($this->named('Petra Leitwerk')->id, DB::table('classes')->where('id', $class->id)->value('deleted_by_id'));
        $lesson = Assignment::onlyTrashed()->where('class_id', $class->id)->firstOrFail();
        $this->postJson("/api/v1/org/assignments/{$lesson->id}/restoration")->assertConflict()->assertJsonPath('code', 'parent_deleted');
        $this->postJson("/api/v1/org/classes/{$class->id}/restoration")->assertOk();
        $this->assertSame($count, Assignment::query()->where('class_id', $class->id)->count());
        $this->assertNull(DB::table('classes')->where('id', $class->id)->value('deleted_by_id'));
    }

    public function test_zugeteilte_person_bleibt(): void
    {
        $this->signIn($this->named('Petra Leitwerk'));
        $member = $this->member('Lea Muster');
        $this->change('DELETE', "/api/v1/org/staff-members/{$member->id}", $member)->assertConflict()->assertJsonPath('code', 'in_use');
        $resource = $this->resource('teaching');
        $this->change('DELETE', "/api/v1/org/resources/{$resource->id}", $resource)->assertConflict()->assertJsonPath('code', 'in_use');
        $free = $this->member('Aline Pool');
        DB::table('absences')->delete();
        $this->change('DELETE', "/api/v1/org/staff-members/{$free->id}", $free)->assertNoContent();
    }

    public function test_budget_sperren(): void
    {
        $editor = $this->named('Sven Verwaltung');
        $leader = $this->named('Petra Leitwerk');
        $resource = $this->resource('assistance');
        $this->signIn($leader)->change('PATCH', "/api/v1/org/resources/{$resource->id}", $resource, ['budget' => 25])->assertOk()->assertJsonPath('budget', 25);
        $this->change('POST', "/api/v1/org/staffing-plans/{$this->plan->id}/budget-lock", $this->plan, ['is_budget_locked' => true])->assertForbidden();
        $this->signIn($editor)->change('POST', "/api/v1/org/staffing-plans/{$this->plan->id}/budget-lock", $this->plan, ['is_budget_locked' => true])->assertOk()->assertJsonPath('is_budget_locked', true);
        $this->signIn($leader)->change('PATCH', "/api/v1/org/resources/{$resource->id}", $resource, ['budget' => 30])->assertConflict()->assertJsonPath('code', 'budget_locked');
        $this->change('DELETE', "/api/v1/org/resources/{$resource->id}", $resource)->assertConflict();
        $this->assertSame('25.00', PlanResource::query()->findOrFail($resource->id)->budget);
        $this->assertDatabaseHas('planning_events', ['event_type' => 'budget.locked']);
    }

    public function test_einsatz_braucht_klasse_und_semester(): void
    {
        $this->signIn($this->named('Petra Leitwerk'));
        $data = ['staffing_plan_id' => $this->plan->id, 'assignment_group' => 'class_lesson', 'unit' => 'weekly_lessons', 'resource_id' => $this->resource('teaching')->id, 'student_lessons' => 2, 'is_first_semester' => false, 'is_second_semester' => false];
        $this->postJson('/api/v1/org/assignments', $data)->assertUnprocessable()->assertJsonStructure(['errors' => ['class_id', 'subject_id', 'is_second_semester']]);
        $this->postJson('/api/v1/org/assignments', [...$data, 'unit' => 'fte'])->assertUnprocessable()->assertJsonStructure(['errors' => ['unit']]);
    }

    public function test_neue_planung_mit_ressourcen(): void
    {
        $school = School::query()->where('school_level', 'primary')->firstOrFail();
        $data = ['school_id' => $school->id, 'school_year_id' => $this->plan->school_year_id, 'student_count' => 200, 'social_index' => 105.5, 'therapy_fte' => 0.4, 'status' => 'planning'];
        $this->signIn($this->named('Petra Leitwerk'))->postJson('/api/v1/org/staffing-plans', $data)->assertForbidden();
        $id = $this->signIn($this->named('Sven Verwaltung'))->postJson('/api/v1/org/staffing-plans', $data)->assertCreated()->json('id');
        $this->assertSame(8, PlanResource::query()->where('staffing_plan_id', $id)->count());
        // 200 × 105.5 × 1.031 / (17.65 × 100)
        $this->assertEqualsWithDelta(12.3253, $this->getJson("/api/v1/org/staffing-plans/{$id}/calculation")->assertOk()->json('staffing.fte'), 0.001);
    }

    public function test_planung_ins_folgejahr(): void
    {
        $next = SchoolYear::query()->where('name', '2028/29')->firstOrFail();
        $this->signIn($this->named('Sven Verwaltung'));
        $uri = "/api/v1/org/staffing-plans/{$this->plan->id}/rollover";
        $id = $this->postJson($uri, ['school_year_id' => $next->id, 'with_allocations' => true])->assertCreated()->json('id');
        $classes = SchoolClass::query()->where('staffing_plan_id', $id)->orderBy('code')->get();
        $this->assertSame(['2A', '2B', '3A', '3B'], $classes->pluck('code')->all());
        $this->assertSame(['1A', '1B', '2A', '2B'], $classes->pluck('previous_code')->all());
        $this->assertSame('3A', $classes[2]->lessonTable->code);
        $this->assertSame(15, StaffMember::query()->where('staffing_plan_id', $id)->count());
        $lea = StaffMember::query()->where('staffing_plan_id', $id)->where('user_id', $this->named('Lea Muster')->id)->firstOrFail();
        $this->assertSame('100.23', $lea->previous_workload_percent);
        $german = Assignment::query()->where('class_id', $classes[0]->id)->whereRelation('subject', 'code', 'D')->firstOrFail();
        $this->assertSame([$lea->id], $german->allocations->pluck('staff_member_id')->all());
        $this->getJson("/api/v1/org/staffing-plans/{$id}/checks")->assertOk();
        $this->postJson($uri, ['school_year_id' => $next->id, 'with_allocations' => false])->assertConflict();
        $this->assertSame(6, SchoolClass::query()->where('staffing_plan_id', $this->plan->id)->count());
    }

    public function test_vorgaben_nur_durch_die_schulverwaltung(): void
    {
        $subject = $this->lesson('1A', 'D')->subject;
        $this->assertNotNull($subject);
        $this->signIn($this->named('Petra Leitwerk'))->change('PATCH', "/api/v1/org/subjects/{$subject->id}", $subject, ['name' => 'X'])->assertForbidden();
        $this->signIn($this->named('Sven Verwaltung'))->change('PATCH', "/api/v1/org/subjects/{$subject->id}", $subject, ['name' => 'Deutsch neu'])->assertOk();
        $this->change('DELETE', "/api/v1/org/subjects/{$subject->id}", $subject)->assertConflict();
        $lesson = $this->lesson('1A', 'D');
        $this->change('PATCH', "/api/v1/org/assignments/{$lesson->id}", $lesson, ['remark' => 'X'])->assertForbidden();
    }
}
