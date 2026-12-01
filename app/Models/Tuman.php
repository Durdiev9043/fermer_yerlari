<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tuman extends Model
{
    protected $table = 'tumanlar';
    protected $fillable = ['nomi'];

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

        if ($u && ! $u->superAdminmi()) {
            $q->where('id', $u->tuman_id);
        }

        return $q;
    }
}
