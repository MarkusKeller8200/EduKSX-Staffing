<?php

namespace App\Api;

use App\Data\StaffingTables;
use App\Models\PlanningModel;
use App\Models\StaffMember;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Beschreibung einer Ressource der API: Tabelle, Rechte, Felder und Unterlisten. */
final readonly class Definition
{
    /** @var array<string, Field> */
    public array $fields;

    /**
     * @param  class-string<PlanningModel>  $model
     * @param  list<string>  $read  eines dieser Rechte genügt
     * @param  list<string>  $write  eines dieser Rechte genügt
     * @param  array<string, string>  $fields
     * @param  array<string, Child>  $children
     * @param  array<string, list<mixed>>  $rules  zusätzliche Prüfregeln
     * @param  list<string>  $readOnly  nur über eigene Aktionen änderbar; `*` = alle
     */
    public function __construct(
        public string $model,
        public Scope $scope,
        public array $read,
        public array $write,
        array $fields,
        public array $children = [],
        public array $rules = [],
        public array $readOnly = [],
    ) {
        $this->fields = Field::parseAll($fields);
    }

    public function table(): string
    {
        return (new $this->model)->getTable();
    }

    public function label(): string
    {
        return StaffingTables::all()[$this->table()]['table'][0];
    }

    public function isWritable(): bool
    {
        return $this->readOnly !== ['*'];
    }

    public function usesTrash(): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($this->model), true);
    }

    /** Feld, an dem die Zeile hängt; nach dem Anlegen fest. */
    public function parentField(): ?string
    {
        return match ($this->scope) {
            Scope::Plan => isset($this->fields['staffing_plan_id']) ? 'staffing_plan_id' : null,
            Scope::Member => 'staff_member_id',
            Scope::Person => 'user_id',
            Scope::Organization => null,
        };
    }

    /**
     * Nach dem Anlegen fest: Ein Wechsel der Person oder der Schule gäbe Umfrage, Ausfälle oder Dossier an andere weiter.
     *
     * @return list<string>
     */
    public function fixedFields(): array
    {
        $fields = array_filter([$this->parentField()]);
        if ($this->scope === Scope::Person) {
            $fields[] = 'school_id';
        }
        if ($this->model === StaffMember::class) {
            $fields[] = 'user_id';
        }

        return $fields;
    }

    /** @return array<string, Field> */
    public function writableFields(): array
    {
        return $this->isWritable() ? array_diff_key($this->fields, array_flip($this->readOnly)) : [];
    }

    /** @return array<string, mixed> */
    public function present(Model $row): array
    {
        $data = ['id' => $row->getKey()];
        foreach ($this->fields as $name => $field) {
            $data[$name] = $field->output($row->getAttribute($name));
        }
        foreach ($this->children as $name => $child) {
            $data[$name] = $row->{$child->relation}
                ->map(fn (Model $entry): array => array_map(fn (Field $field, string $key): mixed => $field->output($entry->getAttribute($key)), $child->fields, array_keys($child->fields)))
                ->map(fn (array $values): array => array_combine(array_keys($child->fields), $values))
                ->values()->all();
        }
        if ($this->usesTrash() && $row->getAttribute('deleted_at') !== null) {
            $data['deleted_at'] = $row->getAttribute('deleted_at')->format('Y-m-d\TH:i:s\Z');
        }

        return [...$data, 'lock_version' => (int) $row->getAttribute('lock_version')];
    }

    /**
     * Felder für ein Formular der Oberfläche, mit Bezeichnung und Hinweis aus dem Datenkatalog.
     *
     * @return array<string, array<string, mixed>>
     */
    public function form(): array
    {
        return [
            ...self::formFields($this->table(), $this->writableFields()),
            ...array_map(fn (Child $child): array => ['type' => 'list', 'label' => '', 'fields' => self::formFields((new $child->model)->getTable(), $child->fields)], $this->children),
        ];
    }

    /**
     * @param  array<string, Field>  $fields
     * @return array<string, array<string, mixed>>
     */
    private static function formFields(string $table, array $fields): array
    {
        $columns = StaffingTables::all()[$table]['columns'];
        $result = [];
        foreach ($fields as $name => $field) {
            $enum = $field->enum();
            $result[$name] = array_filter([
                'type' => $field->type,
                'label' => $columns[$name][1],
                'hint' => $columns[$name][2] ?? null,
                'required' => ! $field->isNullable && $field->type !== 'boolean',
                'default' => $field->default(),
                'maxLength' => $field->type === 'string' ? (int) $field->argument : null,
                'scale' => $field->type === 'decimal' ? $field->precision()['scale'] : null,
                'reference' => $field->reference(),
                'options' => $enum !== null ? $enum::options() : null,
            ], fn (mixed $value): bool => $value !== null && $value !== '');
        }

        return $result;
    }
}
