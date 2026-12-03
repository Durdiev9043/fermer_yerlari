<?php

namespace App\Models;

use App\Models\Concerns\TumanBoyicha;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Fermerga og'zaki berilgan topshiriq (eslatma) */
class Topshiriq extends Model
{
    use TumanBoyicha;

    protected $table = 'topshiriqlar';

    protected $fillable = [
        'fermer_id', 'tuman_id', 'matn', 'beruvchi', 'berilgan_sana', 'muddat',
        'bajarildi', 'bajarilgan_sana', 'natija', 'user_id',
    ];

    protected $casts = [
        'berilgan_sana'   => 'date',
        'muddat'          => 'date',
        'bajarilgan_sana' => 'date',
        'bajarildi'       => 'boolean',
    ];

    public const HOLATLAR = [
        'muddati_otgan' => ['Muddati o\'tgan', 'danger'],
        'bugun'         => ['Muddati bugun', 'warning'],
        'yaqin'         => ['Muddati yaqin', 'warning'],
        'jarayonda'     => ['Bajarilmoqda', 'primary'],
        'bajarildi'     => ['Bajarildi', 'success'],
    ];

    public function fermer(): BelongsTo
    {
        return $this->belongsTo(Fermer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeFaol(Builder $q): Builder
    {
        return $q->where('bajarildi', false);
    }

    /** Bajarilmaganlar: avval muddati o'tganlar, keyin muddati yaqinlar, muddatsizlar oxirida */
    public function scopeMuhimlikBoyicha(Builder $q): Builder
    {
        return $q->orderBy('bajarildi')
                 ->orderByRaw('CASE WHEN muddat IS NULL THEN 1 ELSE 0 END')
                 ->orderBy('muddat')
                 ->orderByDesc('id');
    }

    public function holat(): string
    {
        if ($this->bajarildi) {
            return 'bajarildi';
        }
        if (! $this->muddat) {
            return 'jarayonda';
        }
        if ($this->muddat->lt(today())) {
            return 'muddati_otgan';
        }
        if ($this->muddat->isSameDay(today())) {
            return 'bugun';
        }

        return $this->muddat->lte(today()->addDays(3)) ? 'yaqin' : 'jarayonda';
    }

    public function holatNomi(): string
    {
        return self::HOLATLAR[$this->holat()][0];
    }

    public function holatRangi(): string
    {
        return self::HOLATLAR[$this->holat()][1];
    }

    public function jurnalNomi(): string
    {
        return Str::limit($this->matn, 60);
    }

    public function toApi(): array
    {
        return [
            'id'              => $this->id,
            'fermer_id'       => $this->fermer_id,
            'matn'            => $this->matn,
            'beruvchi'        => $this->beruvchi,
            'berilgan_sana'   => $this->berilgan_sana?->format('Y-m-d'),
            'muddat'          => $this->muddat?->format('Y-m-d'),
            'bajarildi'       => $this->bajarildi,
            'bajarilgan_sana' => $this->bajarilgan_sana?->format('Y-m-d'),
            'natija'          => $this->natija,
            'holat'           => $this->holat(),
            'holat_nomi'      => $this->holatNomi(),
            'kiritgan'        => $this->user?->name,
        ];
    }
}
