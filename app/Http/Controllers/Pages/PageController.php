<?php

namespace App\Http\Controllers\Pages;

use App\Http\Controllers\Controller;
use App\Http\PlanContext;
use Inertia\Inertia;
use Inertia\Response;

/** Grundlage der Seiten mit gewählter Planung. */
abstract class PageController extends Controller
{
    private ?PlanContext $context = null;

    protected function context(): PlanContext
    {
        return $this->context ??= PlanContext::fromRequest(request(), $this->me());
    }

    /**
     * Ohne Planung oder ohne Vorgaben zeigt jede Seite denselben Hinweis; die Daten bleiben dann weg.
     *
     * @param  list<string>  $forms  Ressourcen, die sich auf der Seite bearbeiten lassen
     * @param  \Closure(PlanContext): array<string, mixed>  $data
     */
    protected function planPage(string $page, array $forms, \Closure $data): Response
    {
        $context = $this->context();
        if ($context->view() === null) {
            return Inertia::render('planung/leer', $context->props());
        }

        return Inertia::render($page, [...$context->props(), ...$context->forms($forms), ...$data($context)]);
    }
}
