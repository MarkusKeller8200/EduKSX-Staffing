<?php

namespace App\Planning;

/**
 * Eingaben der Berechnung für eine Schule und ein Schuljahr: reine Werte ohne Datenbank (STF-NF-05). Gleiche Eingaben
 * ergeben immer gleiche Ergebnisse. Alle Listen sind nach Kennung geordnet.
 *
 * @phpstan-type AgeBand array{maximum_age: int, net_hours: float, vacation_days: int}
 * @phpstan-type Person array{id: string, name: string, short_name: string|null, birth_on: string|null, agreed_workload_percent: float|null, is_in_induction: bool}
 * @phpstan-type SchoolClass array{id: string, code: string, grade: int, track: string|null, student_count: int, fte: float, class_lessons: float, teachers: array<string, float|null>}
 * @phpstan-type ResourceData array{id: string, code: string, name: string, unit: string, is_calculated: bool, is_cantonal: bool, budget: float}
 * @phpstan-type Assignment array{id: string, group: string, title: string, class_id: string|null, subject_id: string|null, unit: string, student_lessons: float|null, teacher_amount: float|null, is_half_class: bool, is_first_semester: bool, is_second_semester: bool, hours_factor: float|null, resource_id: string|null, employment_type: string|null, allocations: array<string, float>}
 * @phpstan-type Duty array{id: string, name: string, area: string, funding_type: string, rule_type: string, hours: float|null, base_hours: float|null, base_up_to_lessons: float|null, full_from_lessons: float|null, maximum_hours: float|null, session_count: int|null, attendance_hours: float|null, preparation_hours: float|null, is_relief: bool, is_custodianship: bool, is_compensated: bool, resource_id: string|null, participants: array<string, float|null>}
 * @phpstan-type Offering array{id: string, starts_at_time: string, ends_at_time: string, child_count: int}
 */
final readonly class PlanData
{
    /**
     * @param  array<string, float>  $parameters  Zahlen aus planning_parameters
     * @param  list<AgeBand>  $ageBands  aufsteigend nach Alter
     * @param  array<string, int>  $classSizes  Höchstzahl je Abteilung
     * @param  array{student_count: int, updated_student_count: int|null, social_index: float, gsl_first_year_count: int, gsl_following_year_count: int}  $plan
     * @param  array<string, Person>  $people
     * @param  array<string, SchoolClass>  $classes
     * @param  array<string, ResourceData>  $resources
     * @param  array<string, Assignment>  $assignments
     * @param  array<string, Duty>  $duties
     * @param  list<Offering>  $offerings
     */
    public function __construct(
        public array $parameters,
        public array $ageBands,
        public array $classSizes,
        public array $plan,
        public array $people,
        public array $classes,
        public array $resources,
        public array $assignments,
        public array $duties,
        public array $offerings = [],
    ) {}

    public function parameter(string $key): float
    {
        return $this->parameters[$key] ?? 0.0;
    }
}
