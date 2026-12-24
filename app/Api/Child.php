<?php

namespace App\Api;

use App\Models\PlanningModel;

/** Unterliste, die mit dem Objekt gelesen und als Ganzes geschrieben wird, z. B. die Zuteilungen eines Einsatzes. */
final readonly class Child
{
    /** @var array<string, Field> */
    public array $fields;

    /**
     * @param  class-string<PlanningModel>  $model
     * @param  string  $relation  HasMany am Objekt
     * @param  array<string, string>  $fields  das erste Feld ist je Objekt eindeutig
     */
    public function __construct(public string $model, public string $relation, array $fields)
    {
        $this->fields = Field::parseAll($fields);
    }

    public function key(): string
    {
        return (string) array_key_first($this->fields);
    }
}
