<?php

namespace App\Models;

/**
 * Fach: Fächer mit Kürzel.
 *
 * @property string $code
 * @property string $name
 * @property int $sort_order
 * @property bool $is_active
 */
class Subject extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
