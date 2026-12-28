<?php

namespace App\Jobs;

use App\Models\Deadline;
use App\Services\PlannerDeadlines;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Eine Frist an EduKSX-Planner melden: Es gilt der Stand beim Senden. Gibt es sie nicht mehr, verschwindet sie auch dort.
 * PUT und DELETE sind ohne Nebenwirkung wiederholbar.
 */
class SendDeadline implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> Sekunden bis zum nächsten Versuch */
    public array $backoff = [60, 300, 1800, 7200];

    public function __construct(public readonly string $deadlineId) {}

    public function handle(): void
    {
        if (! PlannerDeadlines::isEnabled()) {
            return;
        }
        $deadline = Deadline::query()->find($this->deadlineId);
        $request = Http::withToken((string) config('staffing.planner.token'))->acceptJson()->timeout(10)->withoutRedirecting();
        $url = rtrim((string) config('staffing.planner.url'), '/').'/api/v1/org/external-deadlines/staffing/'.$this->deadlineId;
        $response = $deadline === null
            ? $request->delete($url)
            : $request->put($url, ['title' => $deadline->title, 'due_on' => substr($deadline->due_on, 0, 10), 'status' => $deadline->is_done ? 'done' : 'open']);
        if ($deadline === null && $response->notFound()) {
            return;
        }
        $response->throwUnlessStatus($deadline === null ? 204 : ($response->created() ? 201 : 200));
    }

    public function failed(): void
    {
        Log::error('staffing.planner.deadline_failed', ['deadline_id' => $this->deadlineId]);
    }
}
