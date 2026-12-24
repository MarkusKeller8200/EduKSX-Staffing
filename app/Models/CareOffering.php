<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Angebot der Tagesstrukturen: Betreuung an einem Wochentag.
 *
 * @property string $staffing_plan_id
 * @property string $name
 * @property int $weekday
 * @property string $starts_at_time
 * @property string $ends_at_time
 * @property int $child_count
 * @property-read StaffingPlan $staffingPlan
 */
class CareOffering extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'child_count' => 'integer',
        ];
    }

    /** @return BelongsTo<StaffingPlan, $this> */
    public function staffingPlan(): BelongsTo
    {
        return $this->belongsTo(StaffingPlan::class, 'staffing_plan_id');
    }
}
