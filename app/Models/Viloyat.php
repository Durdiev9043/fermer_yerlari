<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Viloyat extends Model
{
    protected $table = 'viloyatlar';
    protected $fillable = ['nomi'];

    public function tumanlar(): HasMany
    {
        return $this->hasMany(Tuman::class);
    }

    public function foydalanuvchilar(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Foydalanuvchi ko'ra oladigan viloyatlar */
    public function scopeRuxsatli(Builder $q, ?User $u = null): Builder
    {
        $u ??= auth()->user();

        if ($u && $u->daraja() !== 'respublika') {
            $q->where('id', $u->daraja() === 'viloyat' ? $u->viloyat_id : ($u->tuman?->viloyat_id ?? 0));
        }

        return $q;
    }
}
