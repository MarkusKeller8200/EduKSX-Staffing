<?php

namespace Tests\Feature;

use App\Demo\DemoData;
use App\Enums\Role;
use App\Models\Assignment;
use App\Models\PlanResource;
use App\Models\School;
use App\Models\SchoolAssignment;
use App\Models\StaffingPlan;
use App\Models\StaffMember;
use App\Models\User;
use Carbon\CarbonImmutable;
use EduKSX\Core\OrganizationContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/** Grundlage der Tests mit der erfundenen Sekundarschule Musterhausen; «heute» ist Mittwoch, 20. Januar 2027. */
abstract class StaffingTestCase extends TestCase
{
    use RefreshDatabase;

    protected StaffingPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        config(['hashing.bcrypt.rounds' => 4]);
        $this->travelTo(CarbonImmutable::parse('2027-01-20 08:00', 'Europe/Zurich')->utc());
        $this->artisan('staffing:einrichten')->assertSuccessful();
        DemoData::load();
        $this->plan = StaffingPlan::query()->firstOrFail();
        $this->withHeaders(['X-EduKSX-App' => 'staffing', 'Accept' => 'application/json']);
    }

    protected function tearDown(): void
    {
        OrganizationContext::set(null);
        parent::tearDown();
    }

    /** Neues Konto; Schulleitung und Leitung Tagesstrukturen erhalten die Sekundarschule, ausser mit $school = null. */
    protected function person(Role $role = Role::Reader, School|false|null $school = false): User
    {
        $factory = User::factory()->role($role);
        $user = ($role === Role::Reader ? $factory : $factory->withTwoFactor())->create();
        if ($role->needsSchool() && $school !== null) {
            SchoolAssignment::query()->create(['user_id' => $user->id, 'school_id' => $school !== false ? $school->id : $this->plan->school_id]);
        }

        return $user;
    }

    protected function named(string $name): User
    {
        return User::query()->where('name', $name)->firstOrFail();
    }

    protected function member(string $name): StaffMember
    {
        return StaffMember::query()->where('staffing_plan_id', $this->plan->id)->where('user_id', $this->named($name)->id)->firstOrFail();
    }

    protected function resource(string $code): PlanResource
    {
        return PlanResource::query()->where('staffing_plan_id', $this->plan->id)->where('code', $code)->firstOrFail();
    }

    protected function lesson(string $class, string $subject): Assignment
    {
        return Assignment::query()->where('staffing_plan_id', $this->plan->id)->whereRelation('class', 'code', $class)->whereRelation('subject', 'code', $subject)->firstOrFail();
    }

    /** Anmelden; mit zweitem Faktor bestätigt, falls eingerichtet. */
    protected function signIn(User $user, bool $isConfirmed = true): static
    {
        $session = $isConfirmed && $user->hasTwoFactor() ? ['auth.second_factor_at' => now()->getTimestamp(), 'eduksx.step_up_at' => now()->getTimestamp()] : [];
        $this->flushSession();

        return $this->actingAs($user->fresh() ?? $user)->withSession($session);
    }

    /**
     * Ändernde Anfrage mit dem aktuellen Stand des Objekts.
     *
     * @param  array<string, mixed>  $data
     * @return TestResponse<Response>
     */
    protected function change(string $method, string $uri, object $row, array $data = []): TestResponse
    {
        $row->refresh();

        return $this->json($method, $uri, $data, ['If-Match' => "\"{$row->getKey()}.{$row->getAttribute('lock_version')}\""]);
    }
}
