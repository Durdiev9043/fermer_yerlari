<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tuman extends Model
{
    protected $table = 'tumanlar';
    protected $fillable = ['nomi', 'viloyat_id'];

    public function viloyat(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Viloyat::class);
    }

    public function fermerlar(): HasMany
    {
        return $this->hasMany(Fermer::class);
    }

    public function maydonlar(): HasMany
    {
        return $this->hasMany(YerMaydoni::class);
    }

    public function foydalanuvchilar(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function scopeRuxsatli(Builder $q, ?User $u = null): Builder
    {
        $u ??= auth()->user();

        $ids = $u?->ruxsatliTumanIdlar();
        if ($u && $ids !== null) {
            $q->whereIn('tumanlar.id', $ids);
        }

        return $q;
    }
}
