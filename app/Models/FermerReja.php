<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FermerReja extends Model
{
    protected $table = 'fermer_rejalar';

    protected $fillable = ['fermer_id', 'yil', 'korsatkich', 'birlik', 'reja', 'bajarildi', 'hosildan', 'izoh'];

    protected $casts = [
        'yil'       => 'integer',
        'reja'      => 'float',
        'bajarildi' => 'float',
        'hosildan'  => 'boolean',
    ];

    /** Reja ko'rsatkichlari = ekin turlari ma'lumotnomasi */
    public static function korsatkichlar(): array
    {
        return \App\Models\EkinTuri::nomlar();
    }
    public const BIRLIKLAR = ['tonna', 'sentner', 'ga', 'quti', 'mln so\'m'];

    public function fermer(): BelongsTo
    {
        return $this->belongsTo(Fermer::class);
    }

    /** Bajarilish foizi (bajarilgan qiymat kiritilmagan bo'lsa — null) */
    public function foiz(): ?float
    {
        if ($this->bajarildi === null || $this->reja <= 0) {
            return null;
        }

        return round($this->bajarildi * 100 / $this->reja, 1);
    }

    public function jurnalNomi(): string
    {
        return "{$this->yil}-yil, {$this->korsatkich}";
    }

    public function toApi(): array
    {
        return [
            'id'         => $this->id,
            'yil'        => $this->yil,
            'korsatkich' => $this->korsatkich,
            'birlik'     => $this->birlik,
            'reja'       => $this->reja,
            'bajarildi'  => $this->bajarildi,
            'foiz'       => $this->foiz(),
            'avtomatik'  => (bool) $this->hosildan, // hosil / ekin maydonidan hisoblangan
            'izoh'       => $this->izoh,
        ];
    }
}
