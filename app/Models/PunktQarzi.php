<?php

namespace App\Models;

use App\Models\Concerns\TumanBoyicha;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Fermerning qabul punktidan olgan qarzi (avans, o'g'it, yoqilg'i...) */
class PunktQarzi extends Model
{
    use TumanBoyicha;

    protected $table = 'punkt_qarzlari';
    protected $fillable = ['fermer_id', 'punkt_id', 'tuman_id', 'sana', 'ekin_turi_id', 'ekin', 'sinf', 'miqdor', 'narx', 'summa', 'izoh', 'user_id'];
    protected $casts = ['sana' => 'date', 'summa' => 'float', 'miqdor' => 'float', 'narx' => 'float'];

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

    public function jurnalNomi(): string
    {
        return 'Punkt qarzi: ' . number_format($this->summa, 0, '.', ' ') . " so'm"
            . ($this->miqdor ? " ({$this->ekin}" . ($this->sinf ? ", {$this->sinf}" : '') . ": {$this->miqdor} t)" : '');
    }

    /** Hosil hisobidagi ko'rinishi: "Paxta, I nav — 2,500 t × 9 500 000" */
    public function hosilda(): ?string
    {
        if (! $this->miqdor) {
            return null;
        }

        return trim("{$this->ekin}" . ($this->sinf ? ", {$this->sinf}" : '')) . ' — '
            . rtrim(rtrim(number_format($this->miqdor, 3, ',', ' '), '0'), ',') . ' t'
            . ($this->narx ? ' × ' . number_format($this->narx, 0, '.', ' ') : '');
    }

    public function toApi(): array
    {
        return [
            'id'     => $this->id,
            'sana'   => $this->sana?->format('Y-m-d'),
            'punkt'  => $this->punkt?->nomi,
            'ekin'   => $this->ekin,
            'sinf'   => $this->sinf,
            'miqdor' => $this->miqdor,
            'narx'   => $this->narx,
            'summa'  => $this->summa,
            'izoh'   => $this->izoh,
        ];
    }
}
