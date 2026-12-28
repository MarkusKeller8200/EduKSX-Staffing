<?php

namespace App\Services;

use App\Api\Child;
use App\Api\Definition;
use App\Api\Definitions;
use App\Api\Field;
use App\Api\Scope;
use App\Enums\Role;
use App\Enums\SurveyStatus;
use App\Models\Absence;
use App\Models\Assignment;
use App\Models\AssignmentAllocation;
use App\Models\ClassTeacher;
use App\Models\DossierCategory;
use App\Models\DossierEntry;
use App\Models\JobDutyParticipant;
use App\Models\PlanningModel;
use App\Models\PlanResource;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\StaffingPlan;
use App\Models\StaffingPlanCoordination;
use App\Models\StaffMember;
use App\Models\StaffReview;
use App\Models\SurveyQuestion;
use App\Models\User;
use App\Models\WorkloadSurvey;
use App\Models\WorkloadSurveyAnswer;
use App\Planning\Defaults;
use App\Support\Organization;
use App\Support\SchoolAccess;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Schreibt die Ressourcen der API: Felder und Unterlisten prüfen, Verweise nur innerhalb derselben Planung zulassen,
 * speichern und danach Freigaben auf Änderungen prüfen – alles in einer Transaktion.
 */
final readonly class RecordWriter
{
    public function __construct(private Definition $definition, private User $user) {}

    /** @param  array<string, mixed>  $input */
    public function create(array $input): PlanningModel
    {
        foreach ($this->definition->writableFields() as $name => $field) {
            if (! array_key_exists($name, $input) && $field->hasDefault()) {
                $input[$name] = $field->default();
            }
        }

        return $this->transaction(function () use ($input): PlanningModel {
            $input = $this->newPerson($input);
            $row = new ($this->definition->model);
            $this->fill($row, $input);
            $this->afterCreate($row);

            return $row;
        });
    }

    /** @param  array<string, mixed>  $input  nur geänderte Felder */
    public function update(PlanningModel $row, array $input): PlanningModel
    {
        foreach ($this->definition->fixedFields() as $name) {
            if (array_key_exists($name, $input) && $input[$name] !== $row->getAttribute($name)) {
                throw ValidationException::withMessages([$name => 'Diese Zuordnung lässt sich nicht ändern.']);
            }
        }

        return $this->transaction(function () use ($row, $input): PlanningModel {
            $current = array_intersect_key($this->definition->present($row), $this->definition->writableFields());
            $this->fill($row, [...$current, ...$input]);

            return $row;
        });
    }

    public function delete(PlanningModel $row): void
    {
        $this->transaction(function () use ($row): PlanningModel {
            $this->guard($row);
            $this->refuseInUse($row);
            if ($row instanceof SchoolClass) {
                Assignment::query()->where('class_id', $row->id)->get()->each->delete();
            }
            $row->delete();

            return $row;
        });
    }

    /** Aus dem Papierkorb zurückholen; mit einer Klasse kommen die zusammen mit ihr gelöschten Einsätze zurück. */
    public function restore(PlanningModel $row): PlanningModel
    {
        return $this->transaction(function () use ($row): PlanningModel {
            $this->guard($row);
            if ($row instanceof Assignment && $row->class_id !== null && ! SchoolClass::query()->whereKey($row->class_id)->exists()) {
                throw new ProblemException(409, 'parent_deleted', 'Bitte zuerst die Klasse wiederherstellen.');
            }
            $deletedAt = $row->getAttribute('deleted_at');
            $row->forceFill(['deleted_at' => null, 'deleted_by_id' => null])->save();
            if ($row instanceof SchoolClass && $deletedAt !== null) {
                Assignment::withoutGlobalScope(SoftDeletingScope::class)->whereNotNull('deleted_at')->where('class_id', $row->id)->whereBetween('deleted_at', [$deletedAt->subSeconds(5), $deletedAt])->get()->each->restore();
            }

            return $row;
        });
    }

    /** @param  callable(): PlanningModel  $work */
    private function transaction(callable $work): PlanningModel
    {
        try {
            return DB::transaction(function () use ($work): PlanningModel {
                $row = $work();
                $planId = $row instanceof StaffingPlan ? $row->id : $row->getAttribute('staffing_plan_id');
                if (is_string($planId) && ! in_array($this->definition->table(), ['care_offerings', 'mid_year_changes', 'survey_questions'], true)) {
                    Releases::detectChanges(StaffingPlan::query()->findOrFail($planId));
                }

                return $row;
            });
        } catch (UniqueConstraintViolationException) {
            throw new ProblemException(409, 'duplicate', "Das gibt es schon: {$this->definition->label()} mit diesen Angaben.");
        } catch (QueryException $exception) {
            // Fremdschlüssel: SQLite 19 bzw. PostgreSQL 23001/23503
            if (str_contains($exception->getMessage(), 'FOREIGN KEY') || in_array($exception->getCode(), ['23001', '23503'], true)) {
                throw new ProblemException(409, 'in_use', "{$this->definition->label()} wird noch verwendet, auch Einträge im Papierkorb zählen.");
            }

            throw $exception;
        }
    }

    /** @param  array<string, mixed>  $input */
    private function fill(PlanningModel $row, array $input): void
    {
        $fields = $this->definition->writableFields();
        $rules = [];
        foreach ($fields as $name => $field) {
            $rules[$name] = [...$field->rules(), ...($this->definition->rules[$name] ?? [])];
        }
        $children = array_filter($this->definition->children, fn (string $name): bool => array_key_exists($name, $input), ARRAY_FILTER_USE_KEY);
        foreach ($children as $name => $child) {
            $rules[$name] = ['present', 'array', 'max:300'];
            $rules["{$name}.*"] = ['array'];
            foreach ($child->fields as $key => $field) {
                $rules["{$name}.*.{$key}"] = [...($field->hasDefault() ? ['nullable', ...array_slice($field->rules(), 1)] : $field->rules()), ...($key === $child->key() ? ['distinct'] : [])];
            }
        }
        $validator = Validator::make($input, $rules, attributes: $this->labels($children));
        $data = $validator->validate();
        $values = array_intersect_key($data, $fields);
        $this->crossFields($values);

        $row->fill($values);
        $this->guard($row);
        $this->checkReferences($values, $fields, '');
        $isNew = ! $row->exists;
        $row->save();
        if ($row instanceof School && $row->wasChanged('has_extra_vacation_resource')) {
            StaffingPlan::query()->with('school')->where('school_id', $row->id)->whereRelation('schoolYear', 'ends_on', '>=', now((string) config('staffing.timezone'))->format('Y-m-d'))->get()->each(Defaults::extraVacation(...));
        }
        $hasChanged = false;
        foreach ($children as $name => $child) {
            /** @var list<array<string, mixed>> $entries */
            $entries = array_values($data[$name]);
            foreach ($entries as $i => $entry) {
                $this->checkReferences($entry, $child->fields, "{$name}.{$i}.", $row);
            }
            $hasChanged = $this->sync($row, $child, $entries) || $hasChanged;
        }
        if ($hasChanged && ! $isNew && ! $row->wasChanged()) {
            // Eine geänderte Unterliste ist ein neuer Stand des Objekts (ETag)
            $row->forceFill(['lock_version' => $row->lock_version + 1])->saveQuietly();
        }
        $row->load(array_values(array_map(fn (Child $child): string => $child->relation, $this->definition->children)));
    }

    /**
     * @param  array<string, Child>  $children
     * @return array<string, string>
     */
    private function labels(array $children): array
    {
        $form = $this->definition->form();
        $labels = array_map(fn (array $field): string => '«'.$field['label'].'»', array_filter($form, fn (array $field): bool => $field['type'] !== 'list'));
        foreach (array_keys($children) as $name) {
            foreach ($form[$name]['fields'] as $key => $field) {
                $labels["{$name}.*.{$key}"] = '«'.$field['label'].'»';
            }
        }

        return $labels;
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     * @return bool ob sich etwas geändert hat
     */
    private function sync(PlanningModel $row, Child $child, array $entries): bool
    {
        $key = $child->key();
        $normalize = fn (mixed $value): string => (string) $child->fields[$key]->output($value);
        $relation = $row->{$child->relation}();
        $existing = $relation->get()->keyBy(fn (Model $entry): string => $normalize($entry->getAttribute($key)));
        $kept = [];
        $hasChanged = false;
        foreach ($entries as $entry) {
            foreach ($child->fields as $name => $field) {
                $entry[$name] ??= $field->default();
            }
            $id = $normalize($entry[$key]);
            $kept[$id] = true;
            $current = $existing->get($id);
            if ($current === null) {
                $relation->create($entry);
                $hasChanged = true;
            } else {
                $current->fill($entry)->save();
                $hasChanged = $current->wasChanged() || $hasChanged;
            }
        }
        foreach ($existing as $id => $entry) {
            if (! isset($kept[$id])) {
                $entry->delete();
                $hasChanged = true;
            }
        }

        return $hasChanged;
    }

    /**
     * Verweise nur auf Zeilen, die diese Person sieht, und nur innerhalb derselben Planung.
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, Field>  $fields
     */
    private function checkReferences(array $values, array $fields, string $prefix, ?PlanningModel $parent = null): void
    {
        $planId = $values['staffing_plan_id'] ?? $parent?->getAttribute('staffing_plan_id') ?? ($parent instanceof StaffingPlan ? $parent->id : null);
        $memberId = $values['staff_member_id'] ?? $parent?->getAttribute('staff_member_id');
        $planId ??= $memberId !== null ? StaffMember::query()->whereKey($memberId)->value('staffing_plan_id') : null;
        foreach ($fields as $name => $field) {
            $slug = $field->reference();
            $id = $values[$name] ?? null;
            if ($slug === null || $id === null) {
                continue;
            }
            if ($slug === 'people') {
                $isValid = ($this->definition->scope === Scope::Person && $name === 'user_id' ? SchoolAccess::people($this->user)->whereKeyNot($this->user->id) : User::query()->inOrganization())->whereKey($id)->exists();
            } elseif ($slug === 'schools' && $this->definition->scope === Scope::Person) {
                $schools = SchoolAccess::schoolIds($this->user);
                $plans = StaffingPlan::query()->where('school_id', $id)->select('id');
                $isValid = ($schools === null || in_array($id, $schools, true))
                    && StaffMember::withTrashed()->where('user_id', $values['user_id'])->whereIn('staffing_plan_id', $plans)->exists();
            } elseif ($slug === 'staff-reviews') {
                $isValid = SchoolAccess::query(Definitions::get($slug), $this->user)->whereKey($id)->where('user_id', $values['user_id'])->exists();
            } else {
                $target = Definitions::get($slug);
                $isValid = SchoolAccess::query($target, $this->user)->without(array_keys($target->children))->whereKey($id)
                    ->when($target->parentField() === 'staffing_plan_id' && $planId !== null, fn ($query) => $query->where('staffing_plan_id', $planId))->exists();
            }
            if (! $isValid) {
                throw ValidationException::withMessages([$prefix.$name => 'Diese Auswahl gibt es in dieser Planung nicht.']);
            }
        }
    }

    /** @param  array<string, mixed>  $values */
    private function crossFields(array $values): void
    {
        $errors = match ($this->definition->model) {
            Assignment::class => array_filter([
                'class_id' => $values['assignment_group'] === 'class_lesson' && empty($values['class_id']) ? 'Klassenlektionen brauchen eine Klasse.' : null,
                'subject_id' => $values['assignment_group'] === 'class_lesson' && empty($values['subject_id']) ? 'Klassenlektionen brauchen ein Fach.' : null,
                'name' => $values['assignment_group'] !== 'class_lesson' && empty($values['name']) && empty($values['class_id']) ? 'Bitte eine Bezeichnung oder eine Klasse angeben.' : null,
                'unit' => ! in_array($values['unit'], ['weekly_lessons', 'percent', 'weekly_hours'], true) ? 'Einsätze sind in WL, % oder WStd.' : null,
                'is_second_semester' => ! $values['is_first_semester'] && ! $values['is_second_semester'] ? 'Mindestens ein Semester wählen.' : null,
                'teacher_amount' => empty($values['teacher_amount']) && empty($values['student_lessons']) ? 'Bitte Lektionen der Klasse oder Soll der Lehrpersonen angeben.' : null,
            ]),
            Absence::class => ($values['substitute_id'] ?? null) !== null && $values['substitute_id'] === $values['staff_member_id'] ? ['substitute_id' => 'Eine Person kann sich nicht selbst vertreten.'] : [],
            default => [],
        };
        if (isset($values['starts_on'], $values['ends_on']) && $values['ends_on'] <= $values['starts_on']) {
            $errors['ends_on'] = 'Das Ende liegt vor dem Beginn.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** Regeln, die von der Zeile und der Person abhängen. */
    private function guard(PlanningModel $row): void
    {
        $gate = Gate::forUser($this->user);
        if ($row instanceof SurveyQuestion && $row->exists && $row->isDirty('question') && WorkloadSurveyAnswer::query()->where('survey_question_id', $row->id)->exists()) {
            throw new ProblemException(409, 'in_use', 'Diese Frage hat schon Antworten, ihr Wortlaut lässt sich nicht mehr ändern. Bitte abschalten und eine neue Frage erfassen.');
        }
        if ($row instanceof PlanResource && $gate->denies('parameters.write') && $row->staffingPlan()->value('is_budget_locked')) {
            throw new ProblemException(409, 'budget_locked', 'Das Budget ist durch die Schulverwaltung gesperrt.');
        }
        if ($row instanceof DossierCategory && $row->exists && $row->isDirty('is_employment') && DossierEntry::withTrashed()->where('dossier_category_id', $row->id)->exists()) {
            throw new ProblemException(409, 'in_use', '«Betrifft die Anstellung» lässt sich nicht mehr ändern, sobald es Einträge gibt: Sie würden für die Schulverwaltung sichtbar oder unsichtbar.');
        }
        if ($row instanceof DossierCategory && $row->exists && ! $row->is_employment && $row->retention_years !== null && $row->isDirty('retention_years')
            && ($row->getOriginal('retention_years') ?? PHP_INT_MAX) > $row->retention_years && DossierEntry::withTrashed()->where('dossier_category_id', $row->id)->exists()) {
            throw new ProblemException(409, 'in_use', 'Die Frist lässt sich nur verlängern, sobald es Einträge gibt: Der nächste Löschlauf würde sonst Einträge entfernen, die nur die Schulleitung sieht.');
        }
        if (($row instanceof DossierEntry || $row instanceof StaffReview) && $gate->denies('dossier.write')) {
            // Alter und neuer Stand: Umkategorisieren öffnet keinen Eintrag, der nur zum Lesen freigegeben ist
            $categories = $row instanceof DossierEntry ? array_unique(array_filter([$row->dossier_category_id, $row->getOriginal('dossier_category_id')])) : [];
            $isEmployment = $categories !== [] && DossierCategory::query()->whereKey($categories)->where('is_employment', true)->count() === count($categories);
            if (! $isEmployment) {
                throw ProblemException::common(403, 'forbidden', 'Die Schulverwaltung führt nur Einträge zur Anstellung.');
            }
        }
    }

    /**
     * Eine Person ohne Konto entsteht zusammen mit ihrem Eintrag in der Planung.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function newPerson(array $input): array
    {
        if ($this->definition->model !== StaffMember::class || ! empty($input['user_id'])) {
            return $input;
        }
        $data = Validator::make($input, ['person_name' => ['required', 'string', 'max:120'], 'person_short_name' => ['nullable', 'string', 'max:10']], attributes: ['person_name' => '«Name»', 'person_short_name' => '«Kürzel»'])->validate();
        $person = User::query()->create(['organization_id' => Organization::id(), 'name' => $data['person_name'], 'short_name' => $data['person_short_name'] ?? null, 'role' => Role::Reader, 'password' => Str::random(64)]);

        return [...$input, 'user_id' => $person->id];
    }

    private function afterCreate(PlanningModel $row): void
    {
        if ($row instanceof SchoolClass) {
            ClassLessons::create($row);
        }
        if ($row instanceof StaffingPlan) {
            Defaults::resources($row);
        }
    }

    /** Eine zugeteilte Person verschwindet nicht still aus der Planung, eine eingereichte Umfrage gar nicht. */
    private function refuseInUse(PlanningModel $row): void
    {
        if ($row instanceof WorkloadSurvey && in_array($row->status, [SurveyStatus::Submitted, SurveyStatus::Applied], true)) {
            // Nachbearbeiten geht mit Verlauf (ST-H4), Verschwindenlassen nicht: Umfragen haben keinen Papierkorb
            throw new ProblemException(409, 'submitted', 'Die Umfrage ist eingereicht und lässt sich nicht löschen.');
        }
        if (! $row instanceof StaffMember) {
            return;
        }
        $isUsed = AssignmentAllocation::query()->where('staff_member_id', $row->id)->whereHas('assignment')->exists()
            || JobDutyParticipant::query()->where('staff_member_id', $row->id)->whereHas('jobDuty')->exists()
            || ClassTeacher::query()->where('staff_member_id', $row->id)->whereHas('class')->exists()
            || StaffingPlanCoordination::query()->where('staff_member_id', $row->id)->exists();
        if ($isUsed) {
            throw new ProblemException(409, 'in_use', 'Die Person ist noch Klassen, Einsätzen oder Gefässen zugeteilt. Bitte zuerst dort entfernen.');
        }
        if (Releases::active($row->staffingPlan)->where('staff_member_id', $row->id)->exists()) {
            throw new ProblemException(409, 'in_use', 'Für die Person gilt noch eine Freigabe.');
        }
    }
}
