<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kategorie des Personaldossiers: Gliederung und Aufbewahrung.
 *
 * @property string $name
 * @property int $sort_order
 * @property bool $is_employment
 * @property int|null $retention_years
 * @property-read Collection<int, DossierTemplate> $templates
 */
class DossierCategory extends PlanningModel
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_employment' => 'boolean',
            'retention_years' => 'integer',
        ];
    }

    /** @return HasMany<DossierTemplate, $this> */
    public function templates(): HasMany
    {
        return $this->hasMany(DossierTemplate::class, 'dossier_category_id');
    }
}
