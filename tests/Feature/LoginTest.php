<?php

namespace Tests\Feature;

use App\Auth\SetupLink;
use App\Enums\Role;
use App\Models\User;
use EduKSX\Core\Auth\Totp;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

final class LoginTest extends StaffingTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeaders(['Accept' => 'text/html']);
    }

    /** @return TestResponse<Response> */
    private function login(User $user, string $password = 'nur-fuer-tests-passwort'): TestResponse
    {
        return $this->post('/anmelden', ['email' => $user->email, 'password' => $password]);
    }

    public function test_mitarbeitende_melden_sich_mit_passwort_an(): void
    {
        $user = $this->person();
        $this->login($user, 'falsch-falsch-falsch')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->login($user)->assertRedirect('/uebersicht');
        $this->assertAuthenticatedAs($user);
    }

    public function test_zu_viele_versuche(): void
    {
        $user = $this->person();
        for ($i = 0; $i < 6; $i++) {
            $this->login($user, 'falsch-falsch-falsch');
        }
        $this->login($user)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_schulleitung_braucht_den_zweiten_faktor(): void
    {
        $user = $this->person(Role::Principal);
        $this->login($user)->assertRedirect('/anmelden/code');
        $this->assertGuest();
        $this->post('/anmelden/code', ['code' => '000000'])->assertSessionHasErrors('code');
        $code = Totp::code('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP');
        $this->post('/anmelden/code', ['code' => $code])->assertRedirect('/uebersicht');
        $this->get('/planung/stellenplan')->assertOk();
        // derselbe Code gilt kein zweites Mal
        $this->post('/abmelden');
        $this->login($user);
        $this->post('/anmelden/code', ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_zweiter_faktor_wird_bei_der_ersten_anmeldung_eingerichtet(): void
    {
        $user = User::factory()->role(Role::Admin)->create();
        $this->login($user)->assertRedirect('/anmelden/einrichten');
        $this->get('/anmelden/einrichten')->assertOk();
        $secret = (string) $user->fresh()?->two_factor_secret;
        $this->post('/anmelden/einrichten', ['code' => Totp::code($secret)])->assertRedirect('/anmelden/wiederherstellung');
        $this->get('/anmelden/wiederherstellung')->assertOk();
        $this->get('/anmelden/wiederherstellung')->assertRedirect('/uebersicht');   // nur einmal sichtbar
        $this->get('/admin/benutzer')->assertOk();
    }

    public function test_einrichtungslink_gilt_nur_einmal(): void
    {
        $user = $this->person();
        $link = SetupLink::for($user);
        $this->get($link)->assertOk();
        $this->post($link, ['password' => 'kurz', 'password_confirmation' => 'kurz'])->assertSessionHasErrors('password');
        $new = 'Ein-langes-Muster-Passwort-27';
        $this->post($link, ['password' => $new, 'password_confirmation' => $new])->assertRedirect('/anmelden');
        $this->get($link)->assertForbidden();
        $this->login($user, $new)->assertRedirect('/uebersicht');
    }

    public function test_weiterleitung_nur_auf_eigene_seiten(): void
    {
        $user = $this->person();
        $this->get('/anmelden?ziel=//fremd.example');
        $this->login($user)->assertRedirect('/uebersicht');
        $this->post('/abmelden');
        $this->get('/anmelden?ziel=/meine/umfrage');
        $this->login($user)->assertRedirect('/meine/umfrage');
    }

    public function test_antwort_verraet_nicht_ob_es_ein_konto_gibt(): void
    {
        $message = ['email' => 'E-Mail oder Passwort stimmt nicht.'];
        $this->login($this->person(), 'falsch-falsch-falsch')->assertSessionHasErrors($message);
        $this->post('/anmelden', ['email' => 'niemand@schule.example', 'password' => 'falsch-falsch-falsch'])->assertSessionHasErrors($message);
    }

    public function test_person_ohne_e_mail_kann_sich_nicht_anmelden(): void
    {
        User::factory()->create(['email' => null]);
        $this->post('/anmelden', ['email' => '', 'password' => 'nur-fuer-tests-passwort'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
