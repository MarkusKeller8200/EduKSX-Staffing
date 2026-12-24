<?php

namespace App\Http\Controllers\Pages;

use App\Http\PlanContext;
use App\Models\DossierCategory;
use App\Models\DossierTemplate;
use App\Services\DossierLog;
use App\Support\SchoolAccess;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Gespräche und Personaldossier (STF-F-19, F-20). Die Listen nennen nur Art, Datum und Stand. Texte erscheinen erst in
 * der Akte einer Person; jede solche Einsicht steht im Sicherheitsprotokoll (STF-NF-03).
 */
class PersonnelPages extends PageController
{
    public function reviews(): Response
    {
        $context = $this->context();
        $rows = array_map(fn (array $row): array => array_diff_key($row, ['preparation' => 0, 'result' => 0]), $context->rows('staff-reviews'));
        DossierLog::viewed('staff-reviews', array_column($rows, 'user_id'));

        return Inertia::render('personal/gespraeche', [...$context->props(), ...$context->forms(['staff-reviews']), 'reviews' => $rows, 'people' => $this->people($context)]);
    }

    public function dossier(Request $request): Response
    {
        $context = $this->context();
        $people = $this->people($context);
        $personId = $request->query('person');
        $person = null;
        if (is_string($personId)) {
            abort_unless(isset($people[$personId]), 404);
            DossierLog::viewed('dossier', [$personId]);
            $ofPerson = fn (array $row): bool => $row['user_id'] === $personId;
            $person = [
                'id' => $personId, 'name' => $people[$personId],
                'entries' => array_values(array_filter($context->rows('dossier-entries'), $ofPerson)),
                'reviews' => array_values(array_filter($context->rows('staff-reviews'), $ofPerson)),
            ];
        }

        return Inertia::render('personal/dossier', [
            ...$context->props(), ...$context->forms(['dossier-entries', 'staff-reviews']),
            'people' => $people,
            'person' => $person,
            'categories' => array_values(DossierCategory::query()->with('templates')->orderBy('sort_order')->get()
                ->when(! $context->can('dossier.read'), fn ($categories) => $categories->where('is_employment', true))
                ->map(fn (DossierCategory $category): array => ['id' => $category->id, 'name' => $category->name, 'is_employment' => $category->is_employment, 'templates' => $category->templates->map(fn (DossierTemplate $template): string => $template->title)->values()->all()])->all()),
        ]);
    }

    /** @return array<string, string> users.id → Name */
    private function people(PlanContext $context): array
    {
        return SchoolAccess::people($context->user)->whereKeyNot($context->user->id)->orderBy('name')->pluck('name', 'id')->all();
    }
}
