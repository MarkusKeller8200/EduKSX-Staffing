<?php

namespace App\Http\Controllers\Pages;

use App\Api\Definition;
use App\Api\Definitions;
use App\Api\Scope;
use App\Models\Assignment;
use App\Models\DossierCategory;
use App\Models\DossierEntry;
use App\Models\PlanningModel;
use App\Models\SchoolClass;
use App\Models\StaffMember;
use App\Models\StaffReview;
use App\Services\DossierLog;
use App\Support\SchoolAccess;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Inertia\Inertia;
use Inertia\Response;

/** Vorgaben (STF-F-01, F-03, F-25) und Papierkorb. */
class SettingsPages extends PageController
{
    public function parameters(): Response
    {
        return $this->page('einstellungen/vorgaben', ['planning-parameters'], ['parameters' => $this->context()->rows('planning-parameters'), 'years' => $this->years()]);
    }

    public function lessonTables(): Response
    {
        return $this->page('einstellungen/lektionentafeln', ['lesson-tables', 'subjects'], ['tables' => $this->context()->rows('lesson-tables'), 'subjects' => $this->context()->rows('subjects'), 'years' => $this->years()]);
    }

    public function schools(): Response
    {
        $context = $this->context();

        return $this->page('einstellungen/schuljahre', ['schools', 'school-years', 'staffing-plans', 'dossier-categories'], [
            'schools' => $context->rows('schools'), 'years' => $context->rows('school-years'), 'plans' => $context->rows('staffing-plans'),
            'categories' => $context->can('dossier.employment') ? array_map(Definitions::get('dossier-categories')->present(...), DossierCategory::query()->with('templates')->orderBy('sort_order')->get()->all()) : [],
        ]);
    }

    /** Gelöschte Zeilen, die diese Person wiederherstellen darf; nur Bezeichnung und Datum, keine Inhalte. */
    public function trash(): Response
    {
        $context = $this->context();
        $rows = [];
        foreach (Definitions::all() as $slug => $definition) {
            if (! $definition->usesTrash() || ! array_any($definition->write, $context->can(...))) {
                continue;
            }
            $query = SchoolAccess::query($definition, $context->user)->withoutGlobalScope(SoftDeletingScope::class)->whereNotNull('deleted_at');
            $deleted = $query->orderByDesc('deleted_at')->limit(100)->get();
            if ($definition->scope === Scope::Person) {
                DossierLog::viewed('trash', $deleted->pluck('user_id')->all());
            }
            foreach ($deleted as $row) {
                $rows[] = ['resource' => $slug, 'id' => $row->id, 'type' => $definition->label(), 'title' => $this->title($definition, $row), 'deleted_at' => $row->getAttribute('deleted_at')->format('Y-m-d\TH:i:s\Z')];
            }
        }
        usort($rows, fn (array $a, array $b): int => $b['deleted_at'] <=> $a['deleted_at']);

        return Inertia::render('einstellungen/papierkorb', [...$context->props(), 'rows' => $rows, 'days' => (int) config('staffing.retention.trash_days')]);
    }

    /**
     * @param  list<string>  $forms
     * @param  array<string, mixed>  $data
     */
    private function page(string $page, array $forms, array $data): Response
    {
        return Inertia::render($page, [...$this->context()->props(), ...$this->context()->forms($forms), ...$data]);
    }

    /** @return array<string, string> school_years.id → Name */
    private function years(): array
    {
        return array_column($this->context()->rows('school-years'), 'name', 'id');
    }

    private function title(Definition $definition, PlanningModel $row): string
    {
        return match (true) {
            $row instanceof SchoolClass => $row->code,
            $row instanceof StaffMember, $row instanceof StaffReview, $row instanceof DossierEntry => $row->user->name,
            $row instanceof Assignment => $row->name ?? $row->category ?? 'Lektionen',
            isset($definition->fields['name']) => (string) $row->getAttribute('name'),
            isset($definition->fields['title']) => (string) $row->getAttribute('title'),
            default => $definition->label(),
        };
    }
}
