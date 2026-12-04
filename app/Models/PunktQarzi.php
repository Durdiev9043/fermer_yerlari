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
    protected $fillable = ['fermer_id', 'punkt_id', 'tuman_id', 'sana', 'summa', 'izoh', 'user_id'];
    protected $casts = ['sana' => 'date', 'summa' => 'float'];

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
        return 'Punkt qarzi: ' . number_format($this->summa, 0, '.', ' ') . " so'm";
    }
}
