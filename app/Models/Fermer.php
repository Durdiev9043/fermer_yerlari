<?php

namespace App\Models;

use App\Models\Concerns\TumanBoyicha;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fermer extends Model
{
    use TumanBoyicha;

    protected $table = 'fermerlar';
    protected $fillable = ['nomi', 'stir', 'rahbar', 'telefon', 'tuman_id', 'izoh'];

    public function tuman(): BelongsTo
    {
        return $this->belongsTo(Tuman::class);
    }

    public function maydonlar(): HasMany
    {
        return $this->hasMany(YerMaydoni::class);
    }
}
