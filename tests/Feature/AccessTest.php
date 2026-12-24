<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Organization;
use App\Models\School;
use App\Models\StaffReview;
use App\Models\User;
use EduKSX\Core\OrganizationContext;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;

/** Rechte je Rolle und Trennung der Schulen und Schulgemeinden, erlaubt und verboten (STF-NF-01, STF-NF-02). */
final class AccessTest extends StaffingTestCase
{
    private const ALL = ['reader', 'care_lead', 'principal', 'school_office', 'admin'];

    private const PLANNING = ['principal', 'school_office', 'admin'];

    private const PAGES = [
        '/uebersicht' => self::ALL,
        '/meine/umfrage' => self::ALL,
        '/meine/pensum' => self::ALL,
        '/konto' => self::ALL,
        '/planung/stellenplan' => self::PLANNING,
        '/planung/klassen' => self::PLANNING,
        '/planung/unterricht' => self::PLANNING,
        '/planung/matrix' => self::PLANNING,
        '/planung/personen' => self::PLANNING,
        '/planung/berufsauftrag' => self::PLANNING,
        '/planung/ressourcen' => self::PLANNING,
        '/planung/freigaben' => self::PLANNING,
        '/planung/listen' => self::PLANNING,
        '/planung/vze-tool' => self::PLANNING,
        '/planung/export' => self::PLANNING,
        '/ablaeufe/jahresablauf' => self::PLANNING,
        '/ablaeufe/umfrage' => ['principal'],
        '/ablaeufe/stellvertretungen' => ['principal', 'school_office'],
        '/ablaeufe/mutationen' => self::PLANNING,
        '/ablaeufe/tagesstrukturen' => ['care_lead', ...self::PLANNING],
        '/personal/gespraeche' => ['principal'],
        '/personal/dossier' => ['principal', 'school_office'],
        '/einstellungen/vorgaben' => self::PLANNING,
        '/einstellungen/lektionentafeln' => self::PLANNING,
        '/einstellungen/schuljahre' => ['school_office', 'admin'],
        '/einstellungen/papierkorb' => ['principal', 'school_office'],
        '/admin/benutzer' => ['admin'],
        '/admin/system' => ['admin'],
    ];

    /** @return iterable<string, array{0: string}> */
    public static function roles(): iterable
    {
        foreach (self::ALL as $role) {
            yield $role => [$role];
        }
    }

    #[DataProvider('roles')]
    public function test_seiten(string $role): void
    {
        $this->signIn($this->person(Role::from($role)));
        foreach (self::PAGES as $path => $allowed) {
            $status = $this->get($path)->getStatusCode();
            $this->assertSame(in_array($role, $allowed, true) ? 200 : 403, $status, "{$role} {$path}");
        }
    }

    public function test_ohne_anmeldung_ist_nichts_offen(): void
    {
        foreach (array_keys(self::PAGES) as $path) {
            $this->get($path, ['Accept' => 'text/html'])->assertRedirect('/anmelden');
        }
        $id = (string) Str::uuid7();
        $checked = 0;
        foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
            /** @var Route $route */
            if (str_starts_with($route->uri(), 'api/v1/') && ! str_starts_with((string) $route->getName(), 'eduksx.')) {
                $this->json($route->methods()[0], '/'.str_replace('{id}', $id, $route->uri()))->assertUnauthorized();
                $checked++;
            }
        }
        $this->assertGreaterThan(50, $checked);
    }

    public function test_ohne_zweiten_faktor_nur_eigene_angaben(): void
    {
        $this->signIn($this->person(Role::Principal), false);
        $this->get('/meine/pensum')->assertOk();
        $this->get('/planung/stellenplan')->assertForbidden();
        $this->get('/personal/dossier')->assertForbidden();
    }

    public function test_schulleitung_sieht_nur_ihre_schule(): void
    {
        $primary = School::query()->where('school_level', 'primary')->firstOrFail();
        $this->signIn($this->person(Role::Principal, $primary));
        $page = $this->get("/planung/personen?planung={$this->plan->id}")->assertOk()->viewData('page');
        $this->assertSame('planung/leer', $page['component']);
        $this->assertStringNotContainsString('Jonas Beispiel', (string) json_encode($page));
        $this->get('/planung/personen/'.$this->member('Jonas Beispiel')->id)->assertNotFound();
        $dossier = $this->get('/personal/dossier?person='.$this->named('Jonas Beispiel')->id);
        $this->assertStringNotContainsString('Jonas Beispiel', (string) $dossier->getContent());
    }

    public function test_leitung_tagesstrukturen_sieht_keine_planung(): void
    {
        $this->signIn($this->named('Marco Hort'));
        $page = (string) json_encode($this->get('/ablaeufe/tagesstrukturen')->assertOk()->viewData('page'));
        $this->assertStringContainsString('Marco Hort', $page);
        $this->assertStringNotContainsString('Lea Muster', $page);
        $overview = (string) json_encode($this->get('/uebersicht')->assertOk()->viewData('page'));
        $this->assertStringNotContainsString('Lea Muster', $overview);
    }

    public function test_gespraechsliste_nennt_keine_texte(): void
    {
        StaffReview::query()->firstOrFail()->update(['preparation' => 'geheime Vorbereitung', 'result' => 'geheimes Ergebnis']);
        $this->signIn($this->named('Petra Leitwerk'));
        $page = (string) json_encode($this->get('/personal/gespraeche')->assertOk()->viewData('page'));
        $this->assertStringNotContainsString('geheim', $page);
    }

    public function test_dossier_im_browser_wird_protokolliert(): void
    {
        $this->signIn($this->named('Petra Leitwerk'));
        $this->get('/personal/dossier')->assertOk();
        $this->assertDatabaseMissing('security_events', ['action' => 'dossier.viewed']);
        $this->get('/personal/dossier?person='.$this->named('Lea Muster')->id)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertDatabaseHas('security_events', ['action' => 'dossier.viewed']);
    }

    public function test_eigenes_pensum_erst_nach_der_freigabe(): void
    {
        $this->signIn($this->named('Lea Muster'));
        $this->assertNull($this->get('/meine/pensum')->viewData('page')['props']['workloads'][0]['snapshot']);
        $this->signIn($this->named('Petra Leitwerk'));
        $this->postJson('/api/v1/org/releases/bulk', ['staffing_plan_id' => $this->plan->id, 'staff_member_ids' => [$this->member('Lea Muster')->id]])->assertSuccessful();
        $this->signIn($this->named('Lea Muster'));
        $this->assertNotNull($this->get('/meine/pensum')->viewData('page')['props']['workloads'][0]['snapshot']);
    }

    public function test_schulgemeinden_sind_getrennt(): void
    {
        $other = Organization::query()->create(['name' => 'Andere Schulgemeinde']);
        $stranger = User::factory()->withTwoFactor()->create(['organization_id' => $other->id, 'role' => Role::Admin]);
        $person = $this->named('Lea Muster');
        $class = $this->lesson('1A', 'D')->class_id;

        $this->signIn($stranger);
        $this->assertSame('planung/leer', $this->get('/planung/stellenplan')->assertOk()->viewData('page')['component']);
        $this->getJson('/api/v1/org/classes')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/org/classes/{$class}")->assertNotFound();
        $this->getJson('/api/v1/org/users')->assertOk()->assertJsonCount(1, 'data');
        $this->withHeader('If-Match', '"x.1"')->putJson("/api/v1/org/users/{$person->id}/active", ['is_active' => false])->assertNotFound();
        OrganizationContext::set(null);
        $this->assertTrue($person->fresh()?->isActive());
    }

    public function test_gesperrtes_konto_verliert_den_zugang_sofort(): void
    {
        $user = $this->person();
        $this->signIn($user)->get('/uebersicht')->assertOk();
        $user->update(['disabled_at' => now()]);
        $this->actingAs($user->fresh() ?? $user)->get('/uebersicht', ['Accept' => 'text/html'])->assertRedirect('/anmelden');
    }

    public function test_konten_mit_schulen(): void
    {
        $this->signIn($this->person(Role::Admin));
        $account = ['name' => 'Kim Beispiel', 'email' => 'kim.beispiel@schule.example', 'role' => 'principal', 'school_ids' => [$this->plan->school_id]];
        $response = $this->postJson('/api/v1/org/users', $account)->assertCreated()->assertJsonPath('school_ids', [$this->plan->school_id]);
        $this->assertStringContainsString('/anmelden/passwort/', $response->json('setup_link'));
        $user = User::query()->findOrFail($response->json('id'));
        // Mitarbeitende brauchen keine Schule, die Zuweisung fällt weg
        $this->change('PUT', "/api/v1/org/users/{$user->id}", $user, [...$account, 'role' => 'reader'])->assertOk()->assertJsonPath('school_ids', []);
        $this->postJson('/api/v1/org/users', [...$account, 'email' => null])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/v1/org/users', [...$account, 'email' => 'fremd@schule.example', 'school_ids' => [(string) Str::uuid7()]])->assertUnprocessable();
    }
}
