<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Vorlage für einen Eintrag: Titel und Kategorie.
 *
 * @property string $dossier_category_id
 * @property string $title
 * @property-read DossierCategory $dossierCategory
 */
class DossierTemplate extends PlanningModel
{
    /** @return BelongsTo<DossierCategory, $this> */
    public function dossierCategory(): BelongsTo
    {
        return $this->belongsTo(DossierCategory::class, 'dossier_category_id');
    }
}
