<?php

namespace App\Http\Controllers\Api;

use App\Api\Definition;
use App\Api\Definitions;
use App\Api\Field;
use App\Auth\SecondFactor;
use App\Http\Controllers\Controller;
use App\Models\WorkloadSurvey;
use App\Services\OwnData;
use App\Services\Surveys;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Eigene Daten einer Person: Umfrage, Pensum, freigegebene Gespräche und Auskunft. */
class MeController extends Controller
{
    public function survey(): JsonResponse
    {
        $survey = $this->current();

        return $this->json($this->definition()->present($survey), 200, $survey);
    }

    public function saveSurvey(Request $request): JsonResponse
    {
        $survey = $this->current();
        ETag::requireMatch($request, $survey);
        $fields = array_intersect_key($this->definition()->fields, array_flip(Surveys::OWN_FIELDS));
        Surveys::save($survey, $request->validate([
            ...array_map(fn (Field $field): array => ['sometimes', ...$field->rules()], $fields),
            'answers' => ['sometimes', 'array', 'list', 'max:100'],
            'answers.*.survey_question_id' => ['required', 'uuid', 'distinct'],
            'answers.*.answer' => ['present', 'nullable', 'string', 'max:1000'],
        ], attributes: ['answers.*.answer' => '«Antwort»']));

        return $this->json($this->definition()->present($survey), 200, $survey);
    }

    public function submitSurvey(Request $request): JsonResponse
    {
        $survey = $this->current();
        ETag::requireMatch($request, $survey);
        Surveys::submit($survey);

        return $this->json($this->definition()->present($survey), 200, $survey);
    }

    public function workloads(): JsonResponse
    {
        return $this->json(['data' => OwnData::workloads($this->me())]);
    }

    public function reviews(): JsonResponse
    {
        return $this->json(['data' => OwnData::reviews($this->me())]);
    }

    public function export(): JsonResponse
    {
        $response = $this->json(OwnData::export($this->me()));
        $response->setEncodingOptions(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $response->headers->set('Content-Disposition', 'attachment; filename="eduksx-staffing-meine-daten.json"');

        return $response;
    }

    /** Frische Bestätigung mit dem zweiten Faktor vor heiklen Aktionen (API C1). */
    public function stepUp(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $user = $this->me();
        $wait = SecondFactor::blockedFor($user);
        if ($wait > 0) {
            throw ProblemException::common(429, 'too_many_requests', "Zu viele Versuche. Bitte in {$wait} Sekunden nochmals.", ['Retry-After' => (string) $wait]);
        }
        if (! SecondFactor::check($user, (string) $data['code'])) {
            SecondFactor::failed($user);

            throw ProblemException::common(422, 'validation_failed', 'Der Code stimmt nicht.', [], ['code' => ['Der Code stimmt nicht.']]);
        }
        SecondFactor::clear($user);
        SecondFactor::confirm($request, $user);

        return $this->noContent();
    }

    private function definition(): Definition
    {
        return Definitions::get('workload-surveys');
    }

    private function current(): WorkloadSurvey
    {
        return OwnData::surveys($this->me())->orderByDesc('created_at')->orderByDesc('id')->firstOrFail();
    }
}
