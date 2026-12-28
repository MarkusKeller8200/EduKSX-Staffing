<?php

namespace App\Http;

use App\Api\Definition;
use App\Api\Definitions;
use App\Api\Scope;
use App\Models\PlanningParameter;
use App\Models\StaffingPlan;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Models\User;
use App\Services\PlanView;
use App\Support\SchoolAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Gewählte Planung (Schule und Schuljahr) einer Seite samt Formularen und Auswahllisten. Die Wahl kommt als `planung`
 * aus der Adresse und bleibt für die Sitzung; ohne Wahl gilt die jüngste Planung.
 */
final class PlanContext
{
    private const SESSION_KEY = 'staffing_plan_id';

    private ?PlanView $view = null;

    private function __construct(public readonly User $user, public readonly ?StaffingPlan $plan) {}

    public static function fromRequest(Request $request, User $user): self
    {
        $plans = SchoolAccess::plans($user)->with(['school', 'schoolYear']);
        $chosen = $request->query('planung');
        $chosen = is_string($chosen) ? $chosen : $request->session()->get(self::SESSION_KEY);
        $plan = is_string($chosen) && preg_match('/^[0-9a-f-]{36}$/i', $chosen) === 1 ? (clone $plans)->find($chosen) : null;
        $plan ??= $plans->get()->sortBy([['schoolYear.starts_on', 'desc'], ['school.name', 'asc']])->first();
        $request->session()->put(self::SESSION_KEY, $plan?->id);

        return new self($user, $plan);
    }

    public function can(string $ability): bool
    {
        return Gate::forUser($this->user)->allows($ability);
    }

    public function view(): ?PlanView
    {
        return $this->plan !== null && $this->hasParameters() ? $this->view ??= new PlanView($this->plan) : null;
    }

    /** @return array<string, mixed> Kopf jeder Planungsseite: Auswahl, Stand und Hinweis zu den Vorgaben */
    public function props(): array
    {
        return [
            'planning' => [
                'plan' => $this->plan !== null ? Definitions::get('staffing-plans')->present($this->plan) : null,
                'school' => $this->plan?->school->name,
                'school_year' => $this->plan?->schoolYear->name,
                'choices' => array_values(SchoolAccess::plans($this->user)->with(['school', 'schoolYear'])->get()->sortBy([['schoolYear.starts_on', 'desc'], ['school.name', 'asc']])
                    ->map(fn (StaffingPlan $plan): array => ['value' => $plan->id, 'label' => "{$plan->school->name}, {$plan->schoolYear->name}"])->all()),
                'has_parameters' => $this->plan === null || $this->hasParameters(),
                'is_verified' => $this->plan === null || $this->parameters()->where('is_verified', true)->exists(),
            ],
        ];
    }

    /**
     * Formulare und Auswahllisten für Ressourcen der Seite. Die Beschreibung kommt aus App\Api\Definitions, damit
     * Oberfläche und API dieselben Felder, Hinweise und Regeln haben.
     *
     * @param  list<string>  $slugs
     * @return array{forms: array<string, array<string, mixed>>, options: array<string, list<array{value: string, label: string}>>}
     */
    public function forms(array $slugs): array
    {
        $forms = $options = [];
        foreach ($slugs as $slug) {
            $definition = Definitions::get($slug);
            $canWrite = array_any($definition->write, fn (string $ability): bool => $this->can($ability));
            $fields = $definition->form();
            $forms[$slug] = ['label' => $definition->label(), 'can_write' => $canWrite, 'has_trash' => $definition->usesTrash(), 'fields' => $fields];
            foreach ($canWrite ? $this->references($fields) : [] as $reference) {
                $options[$reference] ??= $this->options($reference);
            }
        }

        return ['forms' => $forms, 'options' => $options];
    }

    /** @return list<array<string, mixed>> Zeilen der Ressource; an einer Planung hängende nur aus der gewählten */
    public function rows(string $slug): array
    {
        $definition = Definitions::get($slug);

        return array_values($this->query($definition)->orderBy('created_at')->orderBy('id')->get()->map($definition->present(...))->all());
    }

    /** @return Builder<covariant Model> */
    private function query(Definition $definition): Builder
    {
        $planId = $this->plan?->id;

        return SchoolAccess::query($definition, $this->user)
            ->when($definition->scope === Scope::Plan && $definition->parentField() !== null, fn (Builder $query) => $query->where('staffing_plan_id', $planId))
            ->when($definition->scope === Scope::Member, fn (Builder $query) => $query->whereIn('staff_member_id', StaffMember::query()->where('staffing_plan_id', $planId)->select('id')));
    }

    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @return list<string>
     */
    private function references(array $fields): array
    {
        $found = [];
        foreach ($fields as $field) {
            if (isset($field['fields'])) {
                array_push($found, ...$this->references($field['fields']));
            } elseif (isset($field['reference']) && ! in_array($field['reference'], ['staffing-plans', 'staff-reviews'], true)) {
                $found[] = $field['reference'];
            }
        }

        return $found;
    }

    /** @return list<array{value: string, label: string}> */
    private function options(string $slug): array
    {
        if ($slug === 'people') {
            return self::choices(SchoolAccess::people($this->user)->orderBy('name')->get(), fn (User $user): string => $user->name);
        }
        $query = $this->query(Definitions::get($slug));
        if ($slug === 'staff-members') {
            return self::choices($query->with('user')->get()->sortBy('user.name'), fn (Model $row): string => $row->getAttribute('user')->name);
        }
        if ($slug === 'subjects') {
            return self::choices(Subject::query()->where('is_active', true)->orderBy('sort_order')->get(), fn (Subject $row): string => "{$row->name} ({$row->code})");
        }
        if ($slug === 'lesson-tables' && $this->plan !== null) {
            $query->where('school_year_id', $this->plan->school_year_id);
        }
        if ($slug === 'lesson-tables') {
            return self::choices($query->orderBy('code')->get(), fn (Model $row): string => "{$row->getAttribute('name')} ({$row->getAttribute('code')})");
        }
        if ($slug === 'schools' && ($schools = SchoolAccess::schoolIds($this->user)) !== null) {
            $query->whereKey($schools);
        }
        $label = match ($slug) {
            'classes' => 'code',
            'survey-questions' => 'question',
            default => 'name',
        };

        return self::choices($query->get()->sortBy($label), fn (Model $row): string => mb_substr((string) $row->getAttribute($label), 0, 120));
    }

    /**
     * @template T of Model
     *
     * @param  iterable<T>  $rows
     * @param  \Closure(T): string  $label
     * @return list<array{value: string, label: string}>
     */
    private static function choices(iterable $rows, \Closure $label): array
    {
        $result = [];
        foreach ($rows as $row) {
            $result[] = ['value' => (string) $row->getKey(), 'label' => $label($row)];
        }

        return $result;
    }

    private function hasParameters(): bool
    {
        return $this->parameters()->exists();
    }

    /** @return Builder<PlanningParameter> */
    private function parameters(): Builder
    {
        return PlanningParameter::query()->where('school_year_id', $this->plan?->school_year_id)->where('school_level', $this->plan?->school->school_level->value);
    }
}
