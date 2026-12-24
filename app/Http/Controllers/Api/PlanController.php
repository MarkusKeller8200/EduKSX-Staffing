<?php

namespace App\Http\Controllers\Api;

use App\Api\Definitions;
use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Release;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\StaffingPlan;
use App\Models\WorkloadSurvey;
use App\Services\ClassLessons;
use App\Services\PlanningLog;
use App\Services\PlanView;
use App\Services\RecordWriter;
use App\Services\Releases;
use App\Services\Rollover;
use App\Services\Substitutes;
use App\Services\Surveys;
use App\Services\VzeTool;
use App\Support\SchoolAccess;
use EduKSX\Core\Http\ETag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Fachaktionen einer Planung (KONZEPT-STAFFING §6 API): berechnen, freigeben, anstellen, einladen, übernehmen. */
class PlanController extends Controller
{
    public function calculation(string $id): JsonResponse
    {
        return $this->json($this->view($id)->calculation());
    }

    public function matrix(string $id): JsonResponse
    {
        return $this->json($this->view($id)->matrix());
    }

    public function workloads(string $id): JsonResponse
    {
        return $this->json(['data' => $this->view($id)->workloads()]);
    }

    public function checks(string $id): JsonResponse
    {
        return $this->json(['data' => $this->view($id)->checks()]);
    }

    public function vzeTool(string $id): JsonResponse
    {
        return $this->json(VzeTool::data($this->view($id)));
    }

    /** Soll-Arbeitszeit aus freigegebenen Pensen (ST-G3). */
    public function targetHours(string $id): JsonResponse
    {
        return $this->json($this->view($id)->targetHours());
    }

    public function workload(string $id): JsonResponse
    {
        $member = SchoolAccess::member($this->me(), $id);

        return $this->json((new PlanView($member->staffingPlan))->workload($member->id));
    }

    /** Budget sperren oder entsperren (ST-E5). */
    public function lockBudget(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['is_budget_locked' => ['required', 'boolean']]);
        $plan = $this->changeable($request, $id);
        if ($plan->is_budget_locked !== (bool) $data['is_budget_locked']) {
            $plan->update(['is_budget_locked' => (bool) $data['is_budget_locked']]);
            PlanningLog::add($plan->id, 'budget.locked', $plan->is_budget_locked ? 'Budget gesperrt' : 'Budget entsperrt');
        }

        return $this->plan($plan);
    }

    /** Planung der Tagesstrukturen freigeben (ST-K5). */
    public function releaseCare(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['is_care_released' => ['required', 'boolean']]);
        $plan = $this->changeable($request, $id);
        if ($plan->is_care_released !== (bool) $data['is_care_released']) {
            $plan->update(['is_care_released' => (bool) $data['is_care_released']]);
            PlanningLog::add($plan->id, 'care.released', $plan->is_care_released ? 'Tagesstrukturen freigegeben' : 'Freigabe der Tagesstrukturen aufgehoben');
        }

        return $this->plan($plan);
    }

    /** Planung ins Folgejahr übernehmen (ST-A3). */
    public function rollover(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['school_year_id' => ['required', 'uuid'], 'with_allocations' => ['required', 'boolean']]);
        $plan = Rollover::run(SchoolAccess::plan($this->me(), $id), SchoolYear::query()->whereKey($data['school_year_id'])->firstOrFail(), (bool) $data['with_allocations']);

        return $this->json(Definitions::get('staffing-plans')->present($plan->refresh()), 201, $plan);
    }

    /** Fehlende Klassenlektionen aus der Lektionentafel ergänzen. */
    public function createLessons(string $id): JsonResponse
    {
        $class = SchoolClass::query()->whereIn('staffing_plan_id', SchoolAccess::plans($this->me())->select('id'))->findOrFail($id);

        return $this->json(['created' => ClassLessons::create($class)]);
    }

    public function release(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['remark' => ['nullable', 'string', 'max:1000']]);
        $member = SchoolAccess::member($this->me(), $id);
        $releases = Releases::release($member->staffingPlan, [$member->id], $data['remark'] ?? null);
        $release = $releases->first() ?? Releases::active($member->staffingPlan)->where('staff_member_id', $member->id)->firstOrFail();

        return $this->present($release, $releases->isEmpty() ? 200 : 201);
    }

    /** Sammelfreigabe (ST-F1). */
    public function releaseMany(Request $request): JsonResponse
    {
        $data = $request->validate(['staffing_plan_id' => ['required', 'uuid'], 'staff_member_ids' => ['required', 'array', 'max:500'], 'staff_member_ids.*' => ['uuid', 'distinct']]);
        $releases = Releases::release(SchoolAccess::plan($this->me(), $data['staffing_plan_id']), array_values($data['staff_member_ids']));

        return $this->json(['data' => array_values($releases->map(Definitions::get('releases')->present(...))->all())], 201);
    }

    public function comparison(string $id): JsonResponse
    {
        $release = $this->releaseRow($id);

        return $this->json(Releases::compare($release, (new PlanView($release->staffMember->staffingPlan))->calculator->snapshot($release->staff_member_id)));
    }

    public function withdraw(Request $request, string $id): JsonResponse
    {
        return $this->present(Releases::withdraw($this->matching($request, $id)));
    }

    public function employ(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['administration_note' => ['nullable', 'string', 'max:1000']]);

        return $this->present(Releases::employ($this->matching($request, $id), $data['administration_note'] ?? null));
    }

    public function acknowledge(Request $request, string $id): JsonResponse
    {
        return $this->present(Releases::acknowledge($this->matching($request, $id)));
    }

    public function invite(Request $request): JsonResponse
    {
        $data = $request->validate(['staffing_plan_id' => ['required', 'uuid'], 'staff_member_ids' => ['required', 'array', 'max:500'], 'staff_member_ids.*' => ['uuid', 'distinct']]);

        return $this->json(Surveys::invite(SchoolAccess::plan($this->me(), $data['staffing_plan_id']), array_values($data['staff_member_ids'])));
    }

    public function applySurvey(Request $request, string $id): JsonResponse
    {
        /** @var WorkloadSurvey $survey */
        $survey = SchoolAccess::query(Definitions::get('workload-surveys'), $this->me())->findOrFail($id);
        ETag::requireMatch($request, $survey);
        Surveys::apply($survey);

        return $this->json(Definitions::get('workload-surveys')->present($survey), 200, $survey);
    }

    /** Vorschläge für eine Stellvertretung (ST-J6). */
    public function substitutes(string $id): JsonResponse
    {
        /** @var Absence $absence */
        $absence = SchoolAccess::query(Definitions::get('absences'), $this->me())->findOrFail($id);

        return $this->json(Substitutes::for($absence, Gate::allows('surveys.manage')));
    }

    /** Einen Tag in den Rapport eintragen (ST-J3); ein vorhandener Tag wird ersetzt, 0 Lektionen löscht ihn. */
    public function report(Request $request, string $id): JsonResponse
    {
        $definition = Definitions::get('absences');
        /** @var Absence $absence */
        $absence = SchoolAccess::query($definition, $this->me())->findOrFail($id);
        ETag::requireMatch($request, $absence);
        $data = $request->validate(['held_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.substr($absence->valid_from, 0, 10), 'before_or_equal:'.substr($absence->valid_until, 0, 10)], 'lessons' => ['required', 'numeric', 'between:0,12', 'decimal:0,1']], attributes: ['held_on' => '«Datum»', 'lessons' => '«Lektionen»']);
        $reports = array_column($definition->present($absence)['reports'], null, 'held_on');
        unset($reports[$data['held_on']]);
        if ((float) $data['lessons'] > 0) {
            $reports[$data['held_on']] = $data;
        }
        ksort($reports);
        $absence = (new RecordWriter($definition, $this->me()))->update($absence, ['reports' => array_values($reports)]);

        return $this->json($definition->present($absence), 200, $absence);
    }

    private function view(string $id): PlanView
    {
        return new PlanView(SchoolAccess::plan($this->me(), $id));
    }

    private function changeable(Request $request, string $id): StaffingPlan
    {
        $plan = SchoolAccess::plan($this->me(), $id);
        ETag::requireMatch($request, $plan);

        return $plan;
    }

    private function plan(StaffingPlan $plan): JsonResponse
    {
        return $this->json(Definitions::get('staffing-plans')->present($plan), 200, $plan);
    }

    private function releaseRow(string $id): Release
    {
        /** @var Release $release */
        $release = SchoolAccess::query(Definitions::get('releases'), $this->me())->findOrFail($id);

        return $release;
    }

    private function matching(Request $request, string $id): Release
    {
        $release = $this->releaseRow($id);
        ETag::requireMatch($request, $release);

        return $release;
    }

    private function present(Release $release, int $status = 200): JsonResponse
    {
        return $this->json(Definitions::get('releases')->present($release), $status, $release);
    }
}
