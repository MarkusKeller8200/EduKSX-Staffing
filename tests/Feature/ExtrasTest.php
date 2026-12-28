<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Jobs\SendDeadline;
use App\Models\Absence;
use App\Models\Deadline;
use App\Models\PlanningParameter;
use App\Models\PlanResource;
use App\Models\SchoolYear;
use App\Models\StaffingPlan;
use App\Models\SurveyQuestion;
use App\Models\WorkloadSurvey;
use App\Services\Rollover;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/** Schülerzuwachs, eigene Fragen, Vorschläge für Stellvertretungen, Fristen an EduKSX-Planner und Soll-Arbeitszeit. */
final class ExtrasTest extends StaffingTestCase
{
    public function test_kredit_bei_zunahme_der_schuelerzahl(): void
    {
        $uri = "/api/v1/org/staffing-plans/{$this->plan->id}";
        $this->signIn($this->named('Sven Verwaltung'))->getJson("{$uri}/calculation")->assertOk()->assertJsonPath('growth', null);
        $fte = $this->getJson("{$uri}/calculation")->json('staffing.fte');
        $count = $this->plan->student_count;
        $this->change('PATCH', $uri, $this->plan, ['updated_student_count' => $count + 4])->assertOk();
        $this->getJson("{$uri}/calculation")->assertJsonPath('growth.students', 4)->assertJsonPath('growth.is_credit', false);
        $this->change('PATCH', $uri, $this->plan, ['updated_student_count' => $count + 5])->assertOk();
        $growth = $this->getJson("{$uri}/calculation")->assertJsonPath('growth.is_credit', true)->assertJsonPath('staffing.fte', $fte)->json('growth');
        $parameters = $this->plan->refresh()->schoolYear->id;
        $base = (float) PlanningParameter::query()->where('school_year_id', $parameters)->where('school_level', $this->plan->school->school_level->value)->value('base_value');
        $this->assertEqualsWithDelta(5 * (float) $this->plan->social_index / 100 / $base, $growth['fte'], 0.0001);
        $this->change('PATCH', $uri, $this->plan, ['updated_student_count' => $count - 6])->assertOk();
        $this->assertLessThan(0, $this->getJson("{$uri}/calculation")->assertJsonPath('growth.is_credit', false)->json('growth.fte'));
    }

    public function test_eigene_fragen_in_der_umfrage(): void
    {
        $leader = $this->named('Petra Leitwerk');
        $member = $this->member('Elena Modell');
        $question = $this->signIn($leader)->postJson('/api/v1/org/survey-questions', ['staffing_plan_id' => $this->plan->id, 'question' => 'Welche Projektwoche möchten Sie leiten?'])->assertCreated()->json('id');
        $off = SurveyQuestion::query()->create(['staffing_plan_id' => $this->plan->id, 'question' => 'Alt', 'is_active' => false]);
        $survey = WorkloadSurvey::query()->where('staff_member_id', $member->id)->firstOrFail();

        $this->signIn($this->named('Elena Modell'))->getJson('/api/v1/org/survey-questions')->assertForbidden();
        $this->withoutVite()->get('/meine/umfrage')->assertOk()->assertSee('Projektwoche')->assertDontSee('"Alt"', false);
        $uri = '/api/v1/me/workload-survey';
        $version = $survey->lock_version;
        $this->change('PATCH', $uri, $survey, ['answers' => [['survey_question_id' => $question, 'answer' => ' Theater ']]])->assertOk()->assertJsonPath('answers', [['survey_question_id' => $question, 'answer' => 'Theater']]);
        $this->assertGreaterThan($version, $survey->refresh()->lock_version);
        $version = $survey->lock_version;
        $this->change('PATCH', $uri, $survey, ['answers' => [['survey_question_id' => $question, 'answer' => 'Zirkus']]])->assertOk();
        $this->assertGreaterThan($version, $survey->refresh()->lock_version);
        $this->change('PATCH', $uri, $survey, ['answers' => [['survey_question_id' => $off->id, 'answer' => 'x']]])->assertUnprocessable();
        $this->getJson('/api/v1/me/export')->assertOk()->assertSee('Zirkus');

        // beantwortete Fragen lassen sich abschalten, nicht löschen; die Schulleitung liest die Antwort
        $row = SurveyQuestion::query()->findOrFail($question);
        $this->signIn($leader)->change('DELETE', "/api/v1/org/survey-questions/{$question}", $row)->assertConflict();
        $this->getJson("/api/v1/org/workload-surveys/{$survey->id}")->assertOk()->assertJsonPath('answers.0.answer', 'Zirkus');
        $this->signIn($this->named('Sven Verwaltung'))->getJson('/api/v1/org/survey-questions')->assertForbidden();

        $this->signIn($this->named('Elena Modell'))->change('PATCH', $uri, $survey, ['answers' => [['survey_question_id' => $question, 'answer' => '']]])->assertOk()->assertJsonCount(0, 'answers');
    }

    public function test_beantwortete_frage_behaelt_ihren_wortlaut(): void
    {
        $question = SurveyQuestion::query()->create(['staffing_plan_id' => $this->plan->id, 'question' => 'Welcher Tag passt?']);
        $uri = "/api/v1/org/survey-questions/{$question->id}";
        $leader = $this->named('Petra Leitwerk');
        $this->signIn($leader)->change('PATCH', $uri, $question, ['question' => 'Welcher Wochentag passt?'])->assertOk();
        $survey = WorkloadSurvey::query()->where('staff_member_id', $this->member('Elena Modell')->id)->firstOrFail();
        $survey->answers()->create(['survey_question_id' => $question->id, 'answer' => 'Dienstag']);
        $this->change('PATCH', $uri, $question, ['question' => 'Welcher Tag passt nicht?'])->assertConflict();
        $this->change('PATCH', $uri, $question, ['is_active' => false])->assertOk();
        $this->assertSame([['question' => 'Welcher Wochentag passt?', 'answer' => 'Dienstag']], $this->signIn($this->named('Elena Modell'))->getJson('/api/v1/me/export')->assertOk()->json('workload_surveys.0.answers'));
    }

    public function test_mehrferien_je_schule_einschaltbar(): void
    {
        $school = $this->plan->school;
        $uri = "/api/v1/org/schools/{$school->id}";
        $codes = fn (): array => array_column($this->getJson("/api/v1/org/staffing-plans/{$this->plan->id}/calculation")->assertOk()->json('resources'), 'code');
        $this->signIn($this->named('Sven Verwaltung'));
        $this->assertNotContains('extra_vacation', $codes());
        $this->change('PATCH', $uri, $school, ['has_extra_vacation_resource' => true])->assertOk();
        $this->assertContains('extra_vacation', $codes());
        $this->change('PATCH', $uri, $school, ['has_extra_vacation_resource' => false])->assertOk();
        $this->assertNotContains('extra_vacation', $codes());
        $this->change('PATCH', $uri, $school, ['has_extra_vacation_resource' => true])->assertOk();
        $this->assertCount(1, array_keys($codes(), 'extra_vacation', true));
        $this->signIn($this->named('Petra Leitwerk'))->change('PATCH', $uri, $school, ['has_extra_vacation_resource' => false])->assertForbidden();
        $year = SchoolYear::query()->create(['name' => '2030/31', 'starts_on' => '2030-08-19', 'ends_on' => '2031-07-18']);
        $next = Rollover::run($this->plan, $year, false);
        $this->assertSame(1, PlanResource::query()->where('staffing_plan_id', $next->id)->where('code', 'extra_vacation')->count());
    }

    public function test_frage_einer_anderen_planung_wird_abgewiesen(): void
    {
        $year = SchoolYear::query()->create(['name' => '2030/31', 'starts_on' => '2030-08-19', 'ends_on' => '2031-07-18']);
        SurveyQuestion::query()->create(['staffing_plan_id' => $this->plan->id, 'question' => 'Aktiv']);
        $next = Rollover::run($this->plan, $year, false);
        $copy = SurveyQuestion::query()->where('staffing_plan_id', $next->id)->sole();
        $survey = WorkloadSurvey::query()->where('staff_member_id', $this->member('Elena Modell')->id)->firstOrFail();
        $this->signIn($this->named('Petra Leitwerk'))->change('PATCH', "/api/v1/org/workload-surveys/{$survey->id}", $survey, ['answers' => [['survey_question_id' => $copy->id, 'answer' => 'x']]])->assertUnprocessable();
    }

    public function test_vorschlaege_fuer_stellvertretungen(): void
    {
        $absence = Absence::query()->where('valid_from', '2027-10-04')->firstOrFail();
        $uri = "/api/v1/org/absences/{$absence->id}/substitutes";
        $rows = $this->signIn($this->named('Petra Leitwerk'))->getJson($uri)->assertOk()->json();
        $this->assertNotEmpty($rows['data']);
        $ids = array_column($rows['data'], 'staff_member_id');
        $this->assertNotContains($absence->staff_member_id, $ids);
        foreach ($rows['data'] as $row) {
            $this->assertTrue($row['is_pool'] || $row['subjects'] !== [] || $rows['subjects'] === []);
        }
        // wer in dieser Zeit selbst fehlt, wird nicht vorgeschlagen
        Absence::query()->create(['staff_member_id' => $ids[0], 'reason' => 'other', 'valid_from' => $absence->valid_until, 'valid_until' => $absence->valid_until, 'weekly_lessons' => 1, 'funding' => 'short_term', 'status' => 'recorded']);
        $this->assertNotContains($ids[0], array_column($this->getJson($uri)->json('data'), 'staff_member_id'));

        // Sperrzeiten stammen aus der Umfrage und bleiben bei der Schulleitung
        WorkloadSurvey::query()->updateOrCreate(['staff_member_id' => $ids[1]], ['status' => 'submitted', 'blocked_times' => 'Mittwoch']);
        $find = fn (array $data): ?string => array_column($data, 'blocked_times', 'staff_member_id')[$ids[1]];
        $this->assertSame('Mittwoch', $find($this->getJson($uri)->json('data')));
        $this->assertNull($find($this->signIn($this->named('Sven Verwaltung'))->getJson($uri)->assertOk()->json('data')));
        $this->signIn($this->named('Lea Muster'))->getJson($uri)->assertForbidden();
        $this->signIn($this->person(Role::Principal, null))->getJson($uri)->assertNotFound();
    }

    public function test_fristen_an_planner(): void
    {
        Http::fake(['planner.example/*' => Http::sequence()->push([], 201)->push([], 200)->push('', 204)->push([], 404)->whenEmpty(Http::response([], 200))]);
        $year = $this->plan->school_year_id;
        Deadline::query()->create(['school_year_id' => $year, 'due_on' => '2027-03-01', 'title' => 'Ohne Anbindung', 'responsible_role' => 'Schulleitung']);
        Http::assertNothingSent();

        config(['staffing.planner' => ['url' => 'https://planner.example/', 'token' => 'geheim']]);
        $deadline = Deadline::query()->create(['school_year_id' => $year, 'due_on' => '2027-03-01', 'title' => 'Stellenplan einreichen', 'responsible_role' => 'Schulleitung']);
        $deadline->update(['is_done' => true]);
        $deadline->delete();
        $url = "https://planner.example/api/v1/org/external-deadlines/staffing/{$deadline->id}";
        $sent = Http::recorded()->map(fn (array $pair): Request => $pair[0]);
        $this->assertSame(['PUT', 'PUT', 'DELETE'], $sent->map->method()->all());
        $this->assertSame([$url], $sent->map->url()->unique()->values()->all());
        $this->assertSame(['title' => 'Stellenplan einreichen', 'due_on' => '2027-03-01', 'status' => 'done'], $sent[1]->data());
        $this->assertTrue($sent[0]->hasHeader('Authorization', 'Bearer geheim'));
        SendDeadline::dispatchSync($deadline->id);   // dort schon weg: kein Fehler
        $this->artisan('staffing:fristen-melden')->assertSuccessful();
        $this->assertSame(4 + Deadline::query()->count(), Http::recorded()->count());
    }

    public function test_soll_arbeitszeit_nur_aus_freigaben(): void
    {
        $uri = "/api/v1/org/staffing-plans/{$this->plan->id}/target-hours";
        $this->signIn($this->named('Petra Leitwerk'));
        $before = count($this->getJson($uri)->assertOk()->json('data'));
        $member = $this->member('Lea Muster');
        $this->postJson("/api/v1/org/staff-members/{$member->id}/release")->assertCreated();
        $rows = array_column($this->getJson($uri)->assertOk()->assertJsonCount($before + 1, 'data')->json('data'), null, 'staff_member_id');
        $this->assertSame(100.2, $rows[$member->id]['workload_percent']);
        $this->assertEqualsWithDelta(1.002 * $rows[$member->id]['net_annual_hours'], $rows[$member->id]['target_hours'], 0.05);
        $this->assertStringNotContainsString('Lea', (string) json_encode($rows));
        $this->signIn($this->named('Marco Hort'))->getJson($uri)->assertForbidden();
        $this->assertSame(1, StaffingPlan::query()->count());
    }
}
