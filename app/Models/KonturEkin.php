<?php

namespace App\Models;

use App\Models\Concerns\TumanBoyicha;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Konturga ma'lum yili ekilgan ekin */
class KonturEkin extends Model
{
    use TumanBoyicha;

    protected $table = 'kontur_ekinlari';

    protected $fillable = [
        'yer_maydoni_id', 'tuman_id', 'fermer_id', 'yil', 'ekin_turi_id', 'ekin', 'navi', 'maydon_ga', 'ekilgan_sana', 'izoh', 'user_id',
    ];

    protected $casts = [
        'yil'          => 'integer',
        'maydon_ga'    => 'float',
        'ekilgan_sana' => 'date:Y-m-d',
    ];

    public function maydon(): BelongsTo
    {
        return $this->belongsTo(YerMaydoni::class, 'yer_maydoni_id');
    }

    public function fermer(): BelongsTo
    {
        return $this->belongsTo(Fermer::class);
    }

    public function jurnalNomi(): string
    {
        return "{$this->yil}-yil, {$this->ekin}";
    }

    public function toApi(): array
    {
        return [
            'id'           => $this->id,
            'yil'          => $this->yil,
            'ekin'         => $this->ekin,
            'navi'         => $this->navi,
            'maydon_ga'    => $this->maydon_ga,
            'ekilgan_sana' => $this->ekilgan_sana?->format('Y-m-d'),
            'fermer'       => $this->relationLoaded('fermer') ? $this->fermer?->nomi : null,
            'izoh'         => $this->izoh,
        ];
    }
}
