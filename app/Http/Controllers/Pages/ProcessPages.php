<?php

namespace App\Http\Controllers\Pages;

use App\Http\PlanContext;
use App\Models\PlanResource;
use App\Services\PlannerDeadlines;
use App\Services\PlanView;
use Inertia\Response;

/** Abläufe im Schuljahr (STF-F-16 bis F-18, F-21, F-22): Fristen, Umfrage, Stellvertretungen, Mutationen, Tagesstrukturen. */
class ProcessPages extends PageController
{
    public function deadlines(): Response
    {
        return $this->planPage('ablaeufe/jahresablauf', ['deadlines'], fn (PlanContext $context): array => [
            'is_sent_to_planner' => PlannerDeadlines::isEnabled(),
            'deadlines' => array_values(array_filter($context->rows('deadlines'), fn (array $row): bool => $row['school_year_id'] === $context->plan?->school_year_id)),
        ]);
    }

    public function survey(): Response
    {
        return $this->planPage('ablaeufe/umfrage', ['workload-surveys', 'survey-questions'], fn (PlanContext $context): array => ['surveys' => $context->rows('workload-surveys'), 'questions' => $context->rows('survey-questions'), 'workloads' => $context->view()?->workloads()]);
    }

    public function absences(): Response
    {
        return $this->planPage('ablaeufe/stellvertretungen', ['absences'], fn (PlanContext $context): array => ['absences' => $context->rows('absences'), 'people' => $this->people($context)]);
    }

    public function changes(): Response
    {
        return $this->planPage('ablaeufe/mutationen', ['mid-year-changes'], fn (PlanContext $context): array => [
            'changes' => $context->rows('mid-year-changes'),
            'people' => $this->people($context),
            'classes' => array_map(fn (array $class): string => $class['code'], $context->view()?->calculator->data->classes ?? []),
        ]);
    }

    /** Die Leitung Tagesstrukturen sieht nur die Angebote und wer dort zugeteilt ist, keine Pensen und Personalien. */
    public function care(): Response
    {
        return $this->planPage('ablaeufe/tagesstrukturen', ['care-offerings'], function (PlanContext $context): array {
            /** @var PlanView $view */
            $view = $context->view();
            $careIds = PlanResource::query()->where('staffing_plan_id', $view->plan->id)->where('code', 'care')->pluck('id')->all();
            $people = [];
            foreach ($view->calculator->data->assignments as $assignment) {
                foreach (in_array($assignment['resource_id'], $careIds, true) ? $assignment['allocations'] : [] as $personId => $amount) {
                    $people[] = ['name' => $view->calculator->data->people[$personId]['name'] ?? '', 'title' => $assignment['title'], 'amount' => PlanView::round($amount), 'unit' => $assignment['unit']];
                }
            }

            return ['offerings' => $context->rows('care-offerings'), 'care' => $view->calculator->care(), 'staff' => $people, 'ratio' => ['care_ratio' => $view->calculator->data->parameter('care_ratio'), 'care_minimum_staff' => $view->calculator->data->parameter('care_minimum_staff'), 'school_weeks' => $view->calculator->data->parameter('school_weeks'), 'care_annual_hours' => $view->calculator->data->parameter('care_annual_hours')]];
        });
    }

    /** @return array<string, string> */
    private function people(PlanContext $context): array
    {
        return $context->view() !== null ? PlanningPages::people($context->view()) : [];
    }
}
