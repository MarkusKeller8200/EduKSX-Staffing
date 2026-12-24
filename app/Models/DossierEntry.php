<?php

namespace App\Models;

use App\Models\Concerns\TracksDeletion;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Eintrag im Personaldossier: Angaben zu einem Dokument.
 *
 * @property string $user_id
 * @property string $school_id
 * @property string $dossier_category_id
 * @property string $title
 * @property string $entry_on
 * @property string|null $note
 * @property string|null $document_uri
 * @property bool $is_shared
 * @property bool $is_shared_with_administration
 * @property string|null $staff_review_id
 * @property-read User $user
 * @property-read DossierCategory $dossierCategory
 * @property-read StaffReview|null $staffReview
 */
class DossierEntry extends PlanningModel
{
    use SoftDeletes, TracksDeletion;

    protected function casts(): array
    {
        return [
            'is_shared' => 'boolean',
            'is_shared_with_administration' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<DossierCategory, $this> */
    public function dossierCategory(): BelongsTo
    {
        return $this->belongsTo(DossierCategory::class, 'dossier_category_id');
    }

    /** @return BelongsTo<StaffReview, $this> */
    public function staffReview(): BelongsTo
    {
        return $this->belongsTo(StaffReview::class, 'staff_review_id');
    }
}
