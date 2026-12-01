<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Ruxsatli() scope: super admin hamma tumanni, qolganlar faqat o'z tumanini ko'radi.
 */
trait TumanBoyicha
{
    public function scopeRuxsatli(Builder $q, ?User $u = null): Builder
    {
        $u ??= auth()->user();

        if ($u && ! $u->superAdminmi()) {
            $q->where($this->getTable() . '.tuman_id', $u->tuman_id);
        }

        return $q;
    }
}
