<?php

namespace App\Models;

use App\Enums\SchoolLevel;

/**
 * Schule: Schulen der Schulgemeinde.
 *
 * @property string $name
 * @property string|null $short_name
 * @property SchoolLevel $school_level
 * @property string|null $platform_id
 * @property bool $has_extra_vacation_resource
 */
class School extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'school_level' => SchoolLevel::class,
            'has_extra_vacation_resource' => 'boolean',
        ];
    }
}
