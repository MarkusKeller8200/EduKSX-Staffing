<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\SchoolLevel;
use App\Models\DossierCategory;
use App\Models\DossierEntry;
use App\Models\Release;
use App\Models\School;
use App\Models\StaffingPlan;
use App\Models\StaffMember;
use App\Models\StaffReview;
use App\Models\User;
use App\Models\WorkloadSurvey;
use Illuminate\Support\Facades\DB;

/** Auflagen aus der Datenschutzprüfung P1 und P2 (docs/DATENSCHUTZ-AUFLAGEN.md). */
class DossierPrivacyTest extends StaffingTestCase
{
    private function otherPlan(): StaffingPlan
    {
        $school = School::query()->create(['name' => 'Schule Beispielberg', 'school_level' => SchoolLevel::Primary]);

        return StaffingPlan::query()->create(['school_id' => $school->id, 'school_year_id' => $this->plan->school_year_id, 'student_count' => 100, 'social_index' => 100, 'status' => 'planning']);
    }

    /** @return array<string, mixed> */
    private function entry(User $person): array
    {
        return ['user_id' => $person->id, 'school_id' => $this->plan->school_id, 'dossier_category_id' => DossierCategory::query()->where('is_employment', true)->firstOrFail()->id, 'title' => 'Test', 'entry_on' => '2027-01-20'];
    }

    private function views(): int
    {
        return DB::table('security_events')->where('action', 'dossier.viewed')->count();
    }

    public function test_andere_schule_sieht_das_dossier_nicht_auch_wenn_sie_die_person_plant(): void
    {
        $noah = $this->named('Noah Probe');
        $review = StaffReview::query()->where('user_id', $noah->id)->firstOrFail();
        $plan = $this->otherPlan();
        $this->signIn($this->person(Role::Principal, $plan->school));
        $this->postJson('/api/v1/org/staff-members', ['staffing_plan_id' => $plan->id, 'user_id' => $noah->id, 'staff_type' => 'teacher', 'employment_type' => 'cantonal'])->assertCreated();

        $this->getJson("/api/v1/org/staff-reviews/{$review->id}")->assertNotFound();
        $this->getJson("/api/v1/org/dossier-entries?user_id={$noah->id}")->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/api/v1/org/dossier-entries', $this->entry($noah))->assertUnprocessable()->assertSee('Auswahl');
        $this->postJson('/api/v1/org/dossier-entries', [...$this->entry($noah), 'school_id' => $plan->school_id])->assertCreated();
    }

    public function test_niemand_fuehrt_das_eigene_dossier(): void
    {
        $petra = $this->named('Petra Leitwerk');
        StaffMember::query()->firstOrCreate(['staffing_plan_id' => $this->plan->id, 'user_id' => $petra->id], ['staff_type' => 'teacher', 'employment_type' => 'cantonal']);
        $own = DossierEntry::query()->create($this->entry($petra));

        $this->signIn($petra)->getJson("/api/v1/org/dossier-entries/{$own->id}")->assertNotFound();
        $this->postJson('/api/v1/org/dossier-entries', $this->entry($petra))->assertUnprocessable();
        $this->get("/personal/dossier?person={$petra->id}")->assertNotFound();
    }

    public function test_schulverwaltung_schaltet_sich_kein_dossier_frei(): void
    {
        $noah = $this->named('Noah Probe');
        $appraisal = DossierCategory::query()->where('name', 'Mitarbeitendenbeurteilung')->firstOrFail();
        $entry = DossierEntry::query()->create([...$this->entry($noah), 'dossier_category_id' => $appraisal->id, 'is_shared_with_administration' => true]);

        $this->signIn($this->named('Sven Verwaltung'));
        $this->change('PATCH', "/api/v1/org/dossier-categories/{$appraisal->id}", $appraisal, ['is_employment' => true])->assertConflict();
        $this->change('PATCH', "/api/v1/org/dossier-categories/{$appraisal->id}", $appraisal, ['retention_years' => 1])->assertUnprocessable();
        $this->change('PATCH', "/api/v1/org/dossier-categories/{$appraisal->id}", $appraisal, ['retention_years' => 12])->assertConflict();
        $appraisal->update(['retention_years' => 12]);
        $this->change('PATCH', "/api/v1/org/dossier-categories/{$appraisal->id}", $appraisal, ['retention_years' => 11])->assertConflict();
        $this->change('PATCH', "/api/v1/org/dossier-categories/{$appraisal->id}", $appraisal, ['retention_years' => 15])->assertOk();
        // freigegeben heisst lesen, nicht umkategorisieren
        $this->change('PATCH', "/api/v1/org/dossier-entries/{$entry->id}", $entry, ['dossier_category_id' => $this->entry($noah)['dossier_category_id']])->assertForbidden();

        $this->signIn($this->person(Role::Admin));
        $this->change('PATCH', "/api/v1/org/dossier-categories/{$appraisal->id}", $appraisal, ['retention_years' => 20])->assertForbidden();
    }

    public function test_person_und_schule_bleiben_fest(): void
    {
        $noah = $this->named('Noah Probe');
        $entry = DossierEntry::query()->create($this->entry($noah));
        $plan = $this->otherPlan();
        $this->signIn($this->named('Sven Verwaltung'));
        $this->change('PATCH', "/api/v1/org/dossier-entries/{$entry->id}", $entry, ['school_id' => $plan->school_id])->assertUnprocessable();
        // auch beim Anlegen nur an einer Schule, an der die Person geplant ist
        $this->postJson('/api/v1/org/dossier-entries', [...$this->entry($noah), 'school_id' => $plan->school_id])->assertUnprocessable();

        $this->signIn($this->named('Petra Leitwerk'));
        $member = $this->member('Noah Probe');
        $this->change('PATCH', "/api/v1/org/staff-members/{$member->id}", $member, ['user_id' => $this->named('Lea Muster')->id])->assertUnprocessable();
        $this->change('PATCH', "/api/v1/org/staff-members/{$member->id}", $member, ['remark' => 'neu'])->assertOk();
    }

    public function test_loeschlauf_behaelt_freigaben_von_personen_die_bleiben(): void
    {
        $member = $this->member('Lea Muster');
        Release::query()->create(['staff_member_id' => $member->id, 'status' => 'withdrawn', 'snapshot' => [], 'released_at' => now(), 'released_by_id' => $this->named('Petra Leitwerk')->id]);
        $member->delete();   // noch Klassen und Einsätzen zugeteilt
        $this->travel(100)->days();
        $this->artisan('staffing:loeschfristen --ausfuehren')->assertSuccessful();
        $this->assertDatabaseHas('staff_members', ['id' => $member->id]);
        $this->assertDatabaseHas('releases', ['staff_member_id' => $member->id]);
    }

    public function test_jede_antwort_mit_inhalt_steht_im_protokoll(): void
    {
        $review = StaffReview::query()->where('user_id', $this->named('Noah Probe')->id)->firstOrFail();
        $uri = "/api/v1/org/staff-reviews/{$review->id}";
        $this->signIn($this->named('Petra Leitwerk'));
        $steps = [
            fn () => $this->change('PATCH', $uri, $review)->assertOk(),
            fn () => $this->get('/personal/gespraeche')->assertOk(),
            function () use ($uri, $review): void {
                $this->change('DELETE', $uri, $review)->assertNoContent();
                $this->get('/einstellungen/papierkorb')->assertOk();
            },
            fn () => $this->postJson("{$uri}/restoration")->assertOk(),
        ];
        foreach ($steps as $i => $step) {
            $before = $this->views();
            $step();
            $this->assertGreaterThan($before, $this->views(), "Schritt {$i}");
        }
    }

    public function test_gespraech_am_eintrag_gehoert_zur_selben_person(): void
    {
        $noah = $this->named('Noah Probe');
        $review = StaffReview::query()->where('user_id', $noah->id)->firstOrFail();
        $this->signIn($this->named('Petra Leitwerk'));
        $this->postJson('/api/v1/org/dossier-entries', [...$this->entry($this->named('Lea Muster')), 'staff_review_id' => $review->id])->assertUnprocessable();
        $this->postJson('/api/v1/org/dossier-entries', [...$this->entry($noah), 'staff_review_id' => $review->id])->assertCreated();
    }

    public function test_eingereichte_umfrage_nur_mit_verlauf_aendern(): void
    {
        $survey = WorkloadSurvey::query()->firstOrFail();
        $survey->forceFill(['status' => 'submitted', 'submitted_at' => now()])->save();
        $this->signIn($this->named('Petra Leitwerk'));
        $this->change('PATCH', "/api/v1/org/workload-surveys/{$survey->id}", $survey, ['wishes' => 'geändert'])->assertOk();
        $this->assertDatabaseHas('data_changes', ['subject_id' => $survey->id, 'action' => 'updated']);
        $this->change('DELETE', "/api/v1/org/workload-surveys/{$survey->id}", $survey)->assertConflict();
    }

    public function test_personen_ohne_planung_werden_geloescht_aktive_konten_nicht(): void
    {
        $unused = User::query()->create(['organization_id' => $this->plan->organization_id, 'name' => 'Nora Ehemals', 'role' => Role::Reader, 'password' => 'x']);
        $active = $this->person();
        $blocked = $this->person();
        $blocked->update(['disabled_at' => now()]);

        $this->travel(100)->days();
        $this->artisan('staffing:loeschfristen --ausfuehren')->assertSuccessful();
        $this->assertModelMissing($unused);
        $this->assertModelMissing($blocked);
        $this->assertModelExists($active);
        $this->assertModelExists($this->named('Lea Muster'));
    }
}
