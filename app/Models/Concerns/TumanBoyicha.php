<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Ruxsatli() scope: super admin — hammasi, viloyat rollari — o'z viloyati tumanlari, tuman rollari — o'z tumani.
 */
trait TumanBoyicha
{
    public function scopeRuxsatli(Builder $q, ?User $u = null): Builder
    {
        $u ??= auth()->user();

        $ids = $u?->ruxsatliTumanIdlar();
        if ($u && $ids !== null) {
            $q->whereIn($this->getTable() . '.tuman_id', $ids);
        }

        return $q;
    }
}
