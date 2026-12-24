<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Eigene Frage der Schule in der Pensenumfrage (ST-H5).
 *
 * @property string $staffing_plan_id
 * @property string $question
 * @property int $sort_order
 * @property bool $is_active
 * @property-read StaffingPlan $staffingPlan
 */
class SurveyQuestion extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<StaffingPlan, $this> */
    public function staffingPlan(): BelongsTo
    {
        return $this->belongsTo(StaffingPlan::class, 'staffing_plan_id');
    }
}
