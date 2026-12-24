<?php

namespace Tests\Feature;

use App\Data\StaffingTables;
use App\Enums\Role;
use App\Models\Absence;
use App\Models\DossierCategory;
use App\Models\DossierEntry;
use App\Models\Release;
use App\Models\StaffReview;
use App\Models\WorkloadSurvey;
use Illuminate\Support\Facades\DB;

/** Freigabe und Anstellung, Pensenumfrage, Stellvertretung, Gespräche und Dossier, Fristen. */
final class ProcessTest extends StaffingTestCase
{
    public function test_freigabe_friert_ein_und_erkennt_aenderungen(): void
    {
        $leader = $this->named('Petra Leitwerk');
        $editor = $this->named('Sven Verwaltung');
        $member = $this->member('Lea Muster');
        $this->signIn($leader);
        $id = $this->postJson("/api/v1/org/staff-members/{$member->id}/release", ['remark' => 'wie besprochen'])->assertCreated()->assertJsonPath('status', 'released')->assertJsonPath('snapshot.workload_percent', 100.2)->json('id');
        $this->postJson("/api/v1/org/staff-members/{$member->id}/release")->assertOk()->assertJsonPath('id', $id);
        $this->postJson("/api/v1/org/releases/{$id}/employment")->assertForbidden();
        $release = Release::query()->findOrFail($id);
        $this->signIn($editor)->change('POST', "/api/v1/org/releases/{$id}/employment", $release, ['administration_note' => 'Vertrag versandt'])->assertOk()->assertJsonPath('status', 'employed');
        $this->assertSame(['staffing.release.created', 'staffing.release.employed'], DB::table('outbox_events')->orderBy('id')->pluck('type')->all());

        // eine Änderung der Planung wird erkannt und einmal gemeldet, der eingefrorene Stand bleibt
        $lesson = $this->lesson('1A', 'D');
        $this->signIn($leader)->change('PATCH', "/api/v1/org/assignments/{$lesson->id}", $lesson, ['allocations' => [['staff_member_id' => $member->id, 'amount' => 4]]])->assertOk();
        $this->change('PATCH', "/api/v1/org/assignments/{$lesson->id}", $lesson, ['remark' => 'nur Text'])->assertOk();
        $release->refresh();
        $this->assertNotNull($release->changed_at);
        $this->assertSame(1, DB::table('outbox_events')->where('type', 'staffing.release.changed')->count());
        $this->getJson("/api/v1/org/releases/{$id}/comparison")->assertOk()->assertJsonPath('is_changed', true)->assertJsonPath('removed', ['1A Deutsch (5 WL)'])->assertJsonPath('added', ['1A Deutsch (4 WL)']);

        // quittieren, dann eine weitere Änderung: erneut melden
        $this->signIn($editor)->change('POST', "/api/v1/org/releases/{$id}/acknowledgement", $release)->assertOk();
        $this->signIn($leader)->change('PATCH', "/api/v1/org/assignments/{$lesson->id}", $lesson, ['allocations' => [['staff_member_id' => $member->id, 'amount' => 3]]])->assertOk();
        $this->assertNull($release->refresh()->acknowledged_at);
        $this->assertSame(2, DB::table('outbox_events')->where('type', 'staffing.release.changed')->count());

        // zurück auf den freigegebenen Stand: der Hinweis verschwindet
        $this->change('PATCH', "/api/v1/org/assignments/{$lesson->id}", $lesson, ['allocations' => [['staff_member_id' => $member->id, 'amount' => 5]]])->assertOk();
        $this->assertNull($release->refresh()->changed_at);
        $this->assertStringNotContainsString('Lea', (string) json_encode(DB::table('outbox_events')->pluck('payload')->all()));
    }

    public function test_sammelfreigabe_und_zurueckziehen(): void
    {
        $this->signIn($this->named('Petra Leitwerk'));
        $ids = [$this->member('Lea Muster')->id, $this->member('Jonas Beispiel')->id];
        $rows = $this->postJson('/api/v1/org/releases/bulk', ['staffing_plan_id' => $this->plan->id, 'staff_member_ids' => $ids])->assertCreated()->assertJsonCount(2, 'data')->json('data');
        $release = Release::query()->findOrFail($rows[0]['id']);
        $this->change('POST', "/api/v1/org/releases/{$release->id}/withdrawal", $release)->assertOk()->assertJsonPath('status', 'withdrawn');
        $this->change('POST', "/api/v1/org/releases/{$release->id}/withdrawal", $release)->assertConflict();
        $this->assertSame(1, Release::query()->where('status', 'released')->count());
        $this->patchJson("/api/v1/org/releases/{$release->id}", [])->assertStatus(405);
    }

    public function test_pensenumfrage_vom_einladen_bis_uebernehmen(): void
    {
        $leader = $this->named('Petra Leitwerk');
        $member = $this->member('Elena Modell');
        $new = $this->member('Marco Hort');
        $this->signIn($leader)->postJson('/api/v1/org/workload-surveys/invitations', ['staffing_plan_id' => $this->plan->id, 'staff_member_ids' => [$member->id, $new->id, $this->member('Lea Muster')->id]])
            ->assertOk()->assertExactJson(['invited' => 1, 'reminded' => 1]);
        $survey = WorkloadSurvey::query()->where('staff_member_id', $member->id)->firstOrFail();
        $this->signIn($this->named('Elena Modell'));
        $this->change('POST', '/api/v1/me/workload-survey/submission', $survey)->assertConflict()->assertJsonPath('code', 'survey_incomplete');
        $this->change('PATCH', '/api/v1/me/workload-survey', $survey, ['continuation' => 'yes', 'desired_workload_percent' => 80, 'status' => 'applied'])->assertOk()->assertJsonPath('status', 'in_progress');
        $this->change('POST', '/api/v1/me/workload-survey/submission', $survey)->assertOk()->assertJsonPath('status', 'submitted');
        $this->change('PATCH', '/api/v1/me/workload-survey', $survey, ['remark' => 'x'])->assertConflict();
        $this->postJson("/api/v1/org/workload-surveys/{$survey->id}/application")->assertForbidden();
        $this->signIn($leader)->change('POST', "/api/v1/org/workload-surveys/{$survey->id}/application", $survey)->assertOk()->assertJsonPath('status', 'applied');
        $this->assertSame('80.00', $member->refresh()->agreed_workload_percent);
    }

    public function test_rapport_einer_stellvertretung(): void
    {
        $this->signIn($this->named('Sven Verwaltung'));
        $absence = Absence::query()->where('valid_from', '2027-10-04')->firstOrFail();
        $uri = "/api/v1/org/absences/{$absence->id}/reports";
        $this->change('POST', $uri, $absence, ['held_on' => '2027-10-05', 'lessons' => 4.5])->assertOk()->assertJsonPath('reports', [['held_on' => '2027-10-05', 'lessons' => 4.5]]);
        $this->change('POST', $uri, $absence, ['held_on' => '2027-12-05', 'lessons' => 4])->assertUnprocessable();
        $this->change('POST', $uri, $absence, ['held_on' => '2027-10-05', 'lessons' => 0])->assertOk()->assertJsonCount(0, 'reports');
        $this->change('PATCH', "/api/v1/org/absences/{$absence->id}", $absence, ['valid_until' => '2027-10-01'])->assertUnprocessable();
        $this->change('PATCH', "/api/v1/org/absences/{$absence->id}", $absence, ['substitute_id' => $absence->staff_member_id])->assertUnprocessable();
    }

    public function test_dossier_nur_fuer_zustaendige_und_mit_protokoll(): void
    {
        $noah = $this->named('Noah Probe');
        $review = StaffReview::query()->where('user_id', $noah->id)->firstOrFail();
        $this->signIn($this->named('Petra Leitwerk'))->getJson("/api/v1/org/staff-reviews/{$review->id}")->assertOk();
        $this->assertDatabaseHas('security_events', ['action' => 'dossier.viewed']);
        $this->getJson("/api/v1/org/dossier-entries?user_id={$noah->id}")->assertOk()->assertJsonCount(2, 'data');

        // Schulverwaltung: nur die Anstellung und ausdrücklich Freigegebenes
        $this->signIn($this->named('Sven Verwaltung'));
        $this->getJson("/api/v1/org/staff-reviews/{$review->id}")->assertNotFound();
        $this->getJson("/api/v1/org/dossier-entries?user_id={$noah->id}")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Anstellungsverfügung');
        $appraisal = DossierCategory::query()->where('name', 'Mitarbeitendenbeurteilung')->firstOrFail();
        $employment = DossierCategory::query()->where('is_employment', true)->firstOrFail();
        $entry = ['user_id' => $noah->id, 'school_id' => $this->plan->school_id, 'dossier_category_id' => $appraisal->id, 'title' => 'Test', 'entry_on' => '2027-01-20'];
        $this->postJson('/api/v1/org/dossier-entries', $entry)->assertForbidden();
        $this->postJson('/api/v1/org/dossier-entries', [...$entry, 'dossier_category_id' => $employment->id])->assertCreated();
        $review->update(['is_shared_with_administration' => true]);
        $this->getJson("/api/v1/org/staff-reviews/{$review->id}")->assertOk();
        $this->change('PATCH', "/api/v1/org/staff-reviews/{$review->id}", $review, ['result' => 'x'])->assertForbidden();

        foreach ([Role::Admin, Role::CareLead, Role::Reader] as $role) {
            $this->signIn($this->person($role))->getJson('/api/v1/org/staff-reviews')->assertForbidden();
        }
        // Schulleitung einer anderen Schule
        $this->signIn($this->person(Role::Principal, null))->getJson("/api/v1/org/staff-reviews/{$review->id}")->assertNotFound();
    }

    public function test_eigene_daten(): void
    {
        $lea = $this->named('Lea Muster');
        $this->signIn($this->named('Petra Leitwerk'))->postJson("/api/v1/org/staff-members/{$this->member('Lea Muster')->id}/release")->assertCreated();
        $this->signIn($lea);
        $this->getJson('/api/v1/me/workloads')->assertOk()->assertJsonPath('data.0.snapshot.workload_percent', 100.2)->assertJsonMissingPath('data.0.snapshot.resources');
        $this->getJson('/api/v1/me/staff-reviews')->assertOk()->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.preparation');
        $export = $this->getJson('/api/v1/me/export')->assertOk();
        $export->assertJsonPath('not_shared.planning_remarks', 1)->assertJsonPath('not_shared.dossier_entries', 2);
        $this->assertStringNotContainsString('wieder 1A übernehmen', $export->getContent());
        // Verlauf nur mit den Feldern, ohne Namen und ohne nicht freigegebene Gespräche und Einträge (Auflage 9)
        $changes = collect($export->json('changes'));
        $this->assertContains('Freigabe', $changes->pluck('subject'));
        $this->assertSame(['occurred_at', 'subject', 'action', 'fields', 'by_self'], array_keys($changes->first()));
        $this->assertCount(StaffReview::query()->where('user_id', $lea->id)->where('is_shared', true)->count(), $changes->where('subject', StaffingTables::all()['staff_reviews']['table'][0])->where('action', 'created'));
        $this->assertStringNotContainsString('Petra Leitwerk', (string) json_encode($changes, JSON_UNESCAPED_UNICODE));
        // ohne Freigabe kein Entwurf
        $this->signIn($this->named('Jonas Beispiel'))->getJson('/api/v1/me/workloads')->assertOk()->assertJsonPath('data.0.snapshot', null);
    }

    public function test_fristen(): void
    {
        $this->artisan('staffing:loeschfristen --ausfuehren')->assertSuccessful();
        $this->assertSame(5, DossierEntry::query()->count());
        // nach Ablauf aller Fristen bleibt von der Planung nichts übrig, auch nicht im Papierkorb
        [$reviews, $members] = [StaffReview::withTrashed()->pluck('id'), DB::table('staff_members')->count()];
        $this->travelTo(now()->setDate(2045, 1, 20));
        $this->artisan('staffing:loeschfristen --ausfuehren')->assertSuccessful();
        foreach (['staffing_plans', 'staff_members', 'classes', 'assignments', 'assignment_allocations', 'job_duties', 'releases', 'workload_surveys', 'absences', 'mid_year_changes', 'staff_reviews', 'dossier_entries', 'care_offerings', 'planning_events'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertGreaterThan(0, DB::table('subjects')->count());
        // Nachweis je gelöschter Zeile, ohne Inhalte (Auflage 17)
        $proofs = DB::table('data_changes')->where('action', 'deleted')->whereNull('changes')->get();
        $this->assertEqualsCanonicalizing($reviews->all(), $proofs->where('subject_type', 'staff_reviews')->pluck('subject_id')->all());
        $this->assertCount($members, $proofs->where('subject_type', 'staff_members'));
    }

    public function test_tagesstrukturen(): void
    {
        $lead = $this->named('Marco Hort');
        $this->signIn($lead)->postJson('/api/v1/org/care-offerings', ['staffing_plan_id' => $this->plan->id, 'name' => 'Morgen', 'weekday' => 1, 'starts_at_time' => '07:00', 'ends_at_time' => '08:00', 'child_count' => 10])->assertCreated();
        $this->postJson('/api/v1/org/care-offerings', ['staffing_plan_id' => $this->plan->id, 'name' => 'Morgen', 'weekday' => 8, 'starts_at_time' => '09:00', 'ends_at_time' => '08:00', 'child_count' => 10])->assertUnprocessable()->assertJsonStructure(['errors' => ['weekday', 'ends_at_time']]);
        $this->change('POST', "/api/v1/org/staffing-plans/{$this->plan->id}/care-release", $this->plan, ['is_care_released' => true])->assertOk();
        $this->getJson('/api/v1/org/staff-members')->assertForbidden();
        $this->getJson("/api/v1/org/staffing-plans/{$this->plan->id}/workloads")->assertForbidden();
    }
}
