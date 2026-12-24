<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Netto-Jahresarbeitszeit nach Alter: Stunden und Ferientage je Altersstufe.
 *
 * @property string $planning_parameter_id
 * @property int $maximum_age
 * @property string $net_hours
 * @property int $vacation_days
 * @property-read PlanningParameter $planningParameter
 */
class PlanningParameterAgeBand extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'maximum_age' => 'integer',
            'net_hours' => 'decimal:2',
            'vacation_days' => 'integer',
        ];
    }

    /** @return BelongsTo<PlanningParameter, $this> */
    public function planningParameter(): BelongsTo
    {
        return $this->belongsTo(PlanningParameter::class, 'planning_parameter_id');
    }
}
