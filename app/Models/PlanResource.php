<?php

namespace App\Models;

use App\Enums\Unit;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ressource: Budget je Ressourcentyp.
 *
 * @property string $staffing_plan_id
 * @property string $code
 * @property string $name
 * @property Unit $unit
 * @property bool $is_calculated
 * @property bool $is_cantonal
 * @property string|null $budget
 * @property int $sort_order
 * @property-read StaffingPlan $staffingPlan
 */
class PlanResource extends PlanningModel
{
    protected $table = 'resources';

    protected function casts(): array
    {
        return [
            'unit' => Unit::class,
            'is_calculated' => 'boolean',
            'is_cantonal' => 'boolean',
            'budget' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<StaffingPlan, $this> */
    public function staffingPlan(): BelongsTo
    {
        return $this->belongsTo(StaffingPlan::class, 'staffing_plan_id');
    }
}
