<?php

namespace App\Http\Controllers\Pages;

use App\Enums\StaffType;
use App\Http\PlanContext;
use App\Http\Present;
use App\Models\Deadline;
use App\Models\StaffMember;
use App\Models\WorkloadSurvey;
use App\Planning\Calculator;
use App\Services\AccountNotices;
use App\Services\OwnData;
use App\Services\PlanView;
use App\Services\VzeTool;
use App\Support\SchoolAccess;
use Inertia\Inertia;
use Inertia\Response;

/** Seiten der Planung (STF-F-01 bis F-15): Übersicht, Stellenplan, Klassen, Unterricht, Personen, Ressourcen, Freigaben. */
class PlanningPages extends PageController
{
    public function overview(): Response
    {
        $context = $this->context();
        $view = $context->can('planning.read_school') ? $context->view() : null;
        $survey = OwnData::surveys($this->me())->orderByDesc('created_at')->first();

        return Inertia::render('uebersicht', [
            ...($context->can('planning.read_school') || $context->can('care.read_school') ? $context->props() : []),
            'notices' => AccountNotices::recent($this->me()),
            'own' => ['survey_status' => $survey?->status->value, 'workloads' => OwnData::workloads($this->me())],
            'summary' => $view !== null ? $this->summary($view) : null,
        ]);
    }

    public function staffing(): Response
    {
        return $this->planPage('planung/stellenplan', ['staffing-plans', 'mid-year-changes'], function (PlanContext $context): array {
            $view = $this->view($context);

            return [
                'calculation' => $view->calculation(),
                'parameters' => $view->calculator->data->parameters,
                'people' => self::people($view),
                'classes' => $context->rows('classes'),
                'class_info' => $view->classes(),
            ];
        });
    }

    public function vzeTool(): Response
    {
        return $this->planPage('planung/vze-tool', [], fn (PlanContext $context): array => ['vze' => VzeTool::data($this->view($context)), 'classes' => $context->rows('classes')]);
    }

    public function classes(): Response
    {
        return $this->planPage('planung/klassen', ['classes'], fn (PlanContext $context): array => ['classes' => $context->rows('classes'), 'class_info' => $this->view($context)->classes(), 'people' => self::people($this->view($context))]);
    }

    public function lessons(): Response
    {
        return $this->planPage('planung/unterricht', ['assignments'], fn (PlanContext $context): array => [
            'assignments' => $context->rows('assignments'),
            'assignment_info' => $this->view($context)->assignments(),
            'people' => self::people($this->view($context)),
            'resources' => array_map(fn (array $resource): string => $resource['name'], $this->view($context)->calculator->data->resources),
        ]);
    }

    public function matrix(): Response
    {
        return $this->planPage('planung/matrix', [], fn (PlanContext $context): array => ['matrix' => $this->view($context)->matrix()]);
    }

    public function members(): Response
    {
        return $this->planPage('planung/personen', ['staff-members'], fn (PlanContext $context): array => ['members' => $context->rows('staff-members'), 'workloads' => $this->view($context)->workloads(), 'releases' => $this->view($context)->releases()]);
    }

    public function member(string $id): Response
    {
        $member = SchoolAccess::member($this->me(), $id);
        request()->session()->put('staffing_plan_id', $member->staffing_plan_id);

        return $this->planPage('planung/person', ['staff-members'], fn (PlanContext $context): array => [
            'member' => array_values(array_filter($context->rows('staff-members'), fn (array $row): bool => $row['id'] === $member->id))[0] ?? abort(404),
            'name' => $member->user->name,
            'short_name' => $member->user->short_name,
            'workload' => $this->view($context)->workload($member->id),
            'release' => $this->view($context)->releases()[$member->id] ?? null,
        ]);
    }

    public function duties(): Response
    {
        return $this->planPage('planung/berufsauftrag', ['job-duties'], function (PlanContext $context): array {
            $calculator = $this->view($context)->calculator;
            $hours = [];
            foreach ($calculator->data->duties as $duty) {
                foreach (array_keys($duty['participants']) as $personId) {
                    $hours[$duty['id']][$personId] = PlanView::round($calculator->dutyHours($duty, $personId));
                }
            }

            return ['duties' => $context->rows('job-duties'), 'hours' => $hours, 'people' => self::people($this->view($context))];
        });
    }

    public function resources(): Response
    {
        return $this->planPage('planung/ressourcen', ['resources'], fn (PlanContext $context): array => ['resources' => $context->rows('resources'), 'usage' => $this->view($context)->resources(), 'people' => self::people($this->view($context))]);
    }

    public function releases(): Response
    {
        return $this->planPage('planung/freigaben', [], fn (PlanContext $context): array => [
            'workloads' => $this->view($context)->workloads(),
            'releases' => $this->view($context)->releases(),
            'events' => Present::planningEvents($this->view($context)->plan->id, self::people($this->view($context))),
        ]);
    }

    /** Pensenübersicht und Präsenzliste zum Drucken (ST-G2), nur mit den Angaben, die auf dem Papier stehen. */
    public function lists(): Response
    {
        return $this->planPage('planung/listen', [], function (PlanContext $context): array {
            $view = $this->view($context);
            $releases = $view->releases();
            $types = StaffMember::query()->where('staffing_plan_id', $view->plan->id)->pluck('staff_type', 'id');
            $people = array_map(fn (array $workload): array => [
                'id' => $workload['staff_member_id'],
                'staff_type' => $types[$workload['staff_member_id']]->value,
                'agreed_percent' => $workload['agreed']['percent'] ?? null,
                'status' => $releases[$workload['staff_member_id']]['status'] ?? null,
                ...array_intersect_key($workload, array_flip(['name', 'short_name', 'lessons', 'workload_percent', 'other_percent', 'total_percent'])),
            ], $view->workloads());
            usort($people, fn (array $a, array $b): int => strcoll($a['name'], $b['name']));

            return ['people' => $people, 'staffTypes' => StaffType::options()];
        });
    }

    /** @return array<string, string> staff_members.id → Name */
    public static function people(PlanView $view): array
    {
        return array_map(fn (array $person): string => $person['name'], $view->calculator->data->people);
    }

    private function view(PlanContext $context): PlanView
    {
        return $context->view() ?? abort(404);
    }

    /** @return array<string, mixed> */
    private function summary(PlanView $view): array
    {
        $releases = $view->releases();
        $open = array_filter($view->calculator->data->assignments, fn (array $assignment): bool => Calculator::target($assignment) - Calculator::allocated($assignment) > 0.005);
        $surveys = WorkloadSurvey::query()->whereIn('staff_member_id', StaffMember::query()->where('staffing_plan_id', $view->plan->id)->select('id'));

        return [
            'staffing' => array_map(PlanView::round(...), $view->calculator->staffing()),
            'classes' => count($view->calculator->data->classes),
            'people' => count($view->calculator->data->people),
            'open_assignments' => count($open),
            'released' => count($releases),
            'employed' => count(array_filter($releases, fn (array $release): bool => $release['status'] === 'employed')),
            'changed' => count(array_filter($releases, fn (array $release): bool => $release['comparison']['is_changed'])),
            'surveys' => (clone $surveys)->count(),
            'surveys_submitted' => $surveys->whereIn('status', ['submitted', 'applied'])->count(),
            'checks' => $view->checks(),
            'deadlines' => array_values(Deadline::query()->where('school_year_id', $view->plan->school_year_id)->where('is_done', false)->orderBy('due_on')->limit(5)->get()
                ->map(fn (Deadline $deadline): array => ['id' => $deadline->id, 'due_on' => substr($deadline->due_on, 0, 10), 'title' => $deadline->title, 'responsible_role' => $deadline->responsible_role])->all()),
        ];
    }
}
