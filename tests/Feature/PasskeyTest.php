<?php

namespace Tests\Feature;

use App\Auth\SetupLink;
use App\Enums\Role;
use App\Mail\AccountChanged;
use App\Models\User;
use App\Services\AccountNotices;
use EduKSX\Core\Auth\Passkeys;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Passkeys (AN13, G-05): der Rahmen um die Bausteine von eduksx/core, der die Signaturen selbst testet. */
final class PasskeyTest extends StaffingTestCase
{
    private function passkey(User $user): string
    {
        DB::table(Passkeys::TABLE)->insert(['id' => $id = (string) Str::uuid7(), 'account_id' => $user->id, 'user_handle' => Str::random(20), 'credential_id' => Str::random(30), 'public_key' => 'x', 'sign_count' => 0, 'backup_eligible' => false, 'label' => 'Laptop', 'created_on' => '2027-01-20']);

        return $id;
    }

    public function test_aufgabe_zum_anmelden_nennt_kein_konto(): void
    {
        $this->passkey($this->person());
        $this->postJson('/anmelden/passkey/optionen')->assertOk()->assertJsonPath('userVerification', 'required')->assertJsonMissingPath('allowCredentials.0');
        $this->withHeaders(['Accept' => 'text/html'])->from('/anmelden')->post('/anmelden/passkey', ['passkey' => '{}'])->assertRedirect('/anmelden')->assertSessionHasErrors('passkey');
        $this->assertGuest();
    }

    public function test_einrichten_nur_mit_zweitem_faktor_und_frischer_bestaetigung(): void
    {
        $user = $this->person(Role::Principal);
        $this->signIn($user)->postJson('/api/v1/me/passkeys/options')->assertOk()->assertJsonPath('user.name', $user->email);
        $this->postJson('/api/v1/me/passkeys', ['passkey' => '{}', 'label' => 'Laptop'])->assertUnprocessable()->assertJsonStructure(['errors' => ['passkey']]);
        $this->assertSame(0, Passkeys::count($user->id));

        $this->travel(11)->minutes();
        $this->postJson('/api/v1/me/passkeys/options')->assertStatus(423)->assertJsonPath('code', 'step_up_required');
        $this->signIn($this->person())->postJson('/api/v1/me/passkeys/options')->assertStatus(423);
        $this->assertNull($this->get('/konto')->viewData('page')['props']['passkeys']);
    }

    public function test_entfernen_nur_eigene(): void
    {
        [$user, $other] = [$this->person(Role::Principal), $this->person(Role::Principal)];
        [$own, $foreign] = [$this->passkey($user), $this->passkey($other)];
        $this->signIn($user)->deleteJson("/api/v1/me/passkeys/{$foreign}")->assertUnprocessable();
        $this->deleteJson("/api/v1/me/passkeys/{$own}")->assertNoContent();
        $this->assertSame([0, 1], [Passkeys::count($user->id), Passkeys::count($other->id)]);
    }

    public function test_bestaetigen_mit_passkey(): void
    {
        $user = $this->person(Role::Admin);
        $this->signIn($user)->postJson('/api/v1/me/step-up/passkey/options')->assertConflict();
        $this->passkey($user);
        $this->postJson('/api/v1/me/step-up/passkey/options')->assertOk()->assertJsonCount(1, 'allowCredentials');
        $this->travel(11)->minutes();
        $this->postJson('/api/v1/me/step-up/passkey', ['passkey' => '{}'])->assertUnprocessable();
        $this->postJson('/api/v1/org/users', [])->assertStatus(423);
    }

    public function test_zuruecksetzen_und_loeschen_entfernt_passkeys(): void
    {
        $principal = $this->person(Role::Principal);
        $this->passkey($principal);
        $this->signIn($this->person(Role::Admin))->change('DELETE', "/api/v1/org/users/{$principal->id}/two-factor", $principal)->assertOk();
        $this->assertSame(0, Passkeys::count($principal->id));

        $former = User::factory()->create(['disabled_at' => now()]);
        $this->passkey($former);
        $this->travel(100)->days();
        $this->artisan('staffing:loeschfristen --ausfuehren')->assertSuccessful();
        $this->assertModelMissing($former);
        $this->assertSame(0, Passkeys::count($former->id));
    }

    public function test_neues_passwort_ueber_den_link_entfernt_passkeys(): void
    {
        $user = $this->person();
        $this->passkey($user);
        $this->post(SetupLink::for($user), ['password' => 'Ein-langes-Muster-Passwort-27', 'password_confirmation' => 'Ein-langes-Muster-Passwort-27'])->assertRedirect('/anmelden');
        $this->assertSame(0, Passkeys::count($user->id));
    }

    public function test_auskunft_nennt_auch_entzogene_schulen(): void
    {
        $principal = $this->person(Role::Principal);
        $principal->schoolAssignments()->get()->each->delete();
        $actions = collect($this->signIn($principal)->getJson('/api/v1/me/export')->assertOk()->json('changes'))->where('subject', 'Zuständigkeit für eine Schule')->pluck('action');
        $this->assertEqualsCanonicalizing(['created', 'deleted'], $actions->all());
    }

    public function test_meldung_wenn_jemand_anderes_das_konto_aendert(): void
    {
        $principal = $this->person(Role::Principal);
        $texts = fn (User $user): array => array_column($this->signIn($user)->get('/uebersicht')->assertOk()->viewData('page')['props']['notices'], 'text');
        $this->assertSame([], $texts($principal));

        $this->signIn($this->person(Role::Admin));
        $this->change('PUT', "/api/v1/org/users/{$principal->id}", $principal, ['name' => $principal->name, 'email' => 'neu@schule.example', 'role' => 'principal', 'school_ids' => [$this->plan->school_id]])->assertOk();
        $this->change('POST', "/api/v1/org/users/{$principal->id}/setup-link", $principal)->assertOk();
        $this->change('DELETE', "/api/v1/org/users/{$principal->id}/two-factor", $principal)->assertOk();

        $this->assertCount(3, $texts($principal));
        $this->assertSame([], $texts($this->person(Role::Principal)));
        $this->travel(91)->days();
        $this->assertSame([], $texts($principal));
    }

    public function test_email_ohne_einzelheiten_wenn_jemand_anderes_das_konto_aendert(): void
    {
        Mail::fake();
        $principal = $this->person(Role::Principal);
        $before = (string) $principal->email;
        $admin = $this->person(Role::Admin);
        $data = ['name' => $principal->name, 'email' => $before, 'role' => 'principal', 'school_ids' => [$this->plan->school_id]];
        $uri = "/api/v1/org/users/{$principal->id}";
        $this->signIn($admin)->change('PUT', $uri, $principal, $data)->assertOk();
        $this->change('PUT', "/api/v1/org/users/{$admin->id}", $admin, ['name' => 'Neuer Name', 'email' => 'admin.neu@schule.example', 'role' => 'admin'])->assertOk();
        Mail::assertNothingQueued();

        // eine neue Adresse leitet die Meldung nicht um; mehrere Änderungen auf einmal ergeben eine E-Mail
        $this->change('PUT', $uri, $principal, [...$data, 'email' => 'neu@schule.example', 'school_ids' => []])->assertOk();
        Mail::assertQueuedCount(1);
        Mail::assertQueued(AccountChanged::class, fn (AccountChanged $mail): bool => $mail->hasTo($before) && ! $mail->hasTo('neu@schule.example'));
        $this->change('DELETE', "{$uri}/two-factor", $principal)->assertOk();
        $this->change('PUT', "{$uri}/active", $principal, ['is_active' => false])->assertOk();
        Mail::assertQueued(AccountChanged::class, fn (AccountChanged $mail): bool => $mail->hasTo('neu@schule.example'));
        Mail::assertQueuedCount(3);
        $text = (new AccountChanged)->render();
        $this->assertStringNotContainsString($principal->name, $text);
        $this->assertStringNotContainsString('http', $text);

        // auch ein neuer Link vom Server aus wird gemeldet
        $this->artisan('staffing:admin-anlegen', ['email' => $admin->refresh()->email, 'name' => 'Neuer Name'])->assertSuccessful();
        Mail::assertQueuedCount(4);

        config(['mail.default' => 'log']);
        $this->change('POST', "{$uri}/setup-link", $principal)->assertOk();
        Mail::assertQueuedCount(4);
    }

    public function test_fehler_beim_versand_nennt_keine_adresse(): void
    {
        config(['mail.mailers.array' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1]]);
        $this->expectExceptionMessage('Hinweis zum Konto nicht versendet: TransportException');
        AccountNotices::mail('person@schule.example');
    }
}
