<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ekin sinfi / navi (I nav, 1-sinf...) va tavsiya narxi */
class EkinSinfi extends Model
{
    protected $table = 'ekin_sinflari';

    protected $fillable = ['ekin_turi_id', 'nomi', 'narx', 'tartib'];

    protected $casts = ['narx' => 'float', 'tartib' => 'integer'];

    public function ekinTuri(): BelongsTo
    {
        return $this->belongsTo(EkinTuri::class);
    }
}
