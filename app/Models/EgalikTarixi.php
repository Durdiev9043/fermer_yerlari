<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EgalikTarixi extends Model
{
    protected $table = 'egalik_tarixi';
    protected $fillable = ['fermer_id', 'dan', 'gacha', 'user_id'];
    protected $casts = ['dan' => 'date', 'gacha' => 'date'];

    public function fermer(): BelongsTo
    {
        return $this->belongsTo(Fermer::class);
    }

    public function maydon(): BelongsTo
    {
        return $this->belongsTo(YerMaydoni::class, 'yer_maydoni_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
