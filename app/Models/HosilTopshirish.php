<?php

namespace App\Models;

use App\Models\Concerns\TumanBoyicha;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kunlik topshirilgan hosil */
class HosilTopshirish extends Model
{
    use TumanBoyicha;

    protected $table = 'hosil_topshirish';
    protected $fillable = ['fermer_id', 'punkt_id', 'tuman_id', 'sana', 'ekin_turi_id', 'ekin', 'sinf', 'miqdor', 'narx', 'summa', 'turi', 'izoh', 'user_id'];
    protected $casts = ['sana' => 'date', 'miqdor' => 'float', 'narx' => 'float', 'summa' => 'float'];

    public const TURLAR = [
        'pullik'     => 'Pullik',
        'qarz_uzish' => 'Qarz uzish uchun',
    ];

    public function fermer(): BelongsTo
    {
        return $this->belongsTo(Fermer::class);
    }

    public function punkt(): BelongsTo
    {
        return $this->belongsTo(QabulPunkti::class, 'punkt_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function turiNomi(): string
    {
        return self::TURLAR[$this->turi] ?? $this->turi;
    }

    public function jurnalNomi(): string
    {
        return "{$this->ekin}" . ($this->sinf ? " ({$this->sinf})" : '') . ": {$this->miqdor} t ({$this->turiNomi()})";
    }

    public function toApi(): array
    {
        return [
            'id'        => $this->id,
            'sana'      => $this->sana?->format('Y-m-d'),
            'punkt'     => $this->punkt?->nomi,
            'punkt_id'  => $this->punkt_id,
            'ekin'      => $this->ekin,
            'sinf'      => $this->sinf,
            'miqdor'    => $this->miqdor,
            'narx'      => $this->narx,
            'summa'     => $this->summa,
            'turi'      => $this->turi,
            'turi_nomi' => $this->turiNomi(),
            'izoh'      => $this->izoh,
        ];
    }
}
