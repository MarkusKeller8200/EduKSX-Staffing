<?php

namespace App\Models\Concerns;

use App\Support\CurrentUser;
use Illuminate\Database\Eloquent\Model;

/** Papierkorb (KONZEPT-STAFFING §6 API): wer eine Zeile gelöscht hat; beim Wiederherstellen wieder leer. */
trait TracksDeletion
{
    public static function bootTracksDeletion(): void
    {
        static::deleting(function (Model $model): void {
            $model->newQueryWithoutScopes()->whereKey($model->getKey())->toBase()->update(['deleted_by_id' => CurrentUser::id()]);
        });
        static::restoring(function (Model $model): void {
            $model->setAttribute('deleted_by_id', null);
        });
    }
}
