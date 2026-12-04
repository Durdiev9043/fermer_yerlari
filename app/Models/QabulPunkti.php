<?php

namespace App\Models;

use App\Models\Concerns\TumanBoyicha;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Hosil qabul punkti (tumanga tegishli) */
class QabulPunkti extends Model
{
    use TumanBoyicha;

    protected $table = 'qabul_punktlari';
    protected $fillable = ['tuman_id', 'nomi', 'turi', 'manzil', 'telefon'];

    public const TURLAR = ['Paxta tozalash zavodi', 'Paxta qabul punkti', "G'alla qabul punkti", 'Klaster', 'Sovutish ombori', 'Boshqa'];

    public function tuman(): BelongsTo
    {
        return $this->belongsTo(Tuman::class);
    }

    public function topshirishlar(): HasMany
    {
        return $this->hasMany(HosilTopshirish::class, 'punkt_id');
    }

    public function qarzlar(): HasMany
    {
        return $this->hasMany(PunktQarzi::class, 'punkt_id');
    }
}
