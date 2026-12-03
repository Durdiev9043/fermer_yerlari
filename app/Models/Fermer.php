<?php

namespace App\Models;

use App\Models\Concerns\TumanBoyicha;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fermer extends Model
{
    use TumanBoyicha;

    protected $table = 'fermerlar';

    protected $fillable = [
        'nomi', 'stir', 'rahbar', 'telefon', 'tuman_id', 'toifa_id', 'izoh', 'soliq_qarzi', 'soliq_qarzi_sana',
    ];

    protected $casts = [
        'soliq_qarzi'      => 'float',
        'soliq_qarzi_sana' => 'date:Y-m-d',
    ];

    public function tuman(): BelongsTo
    {
        return $this->belongsTo(Tuman::class);
    }

    public function toifa(): BelongsTo
    {
        return $this->belongsTo(FermerToifa::class, 'toifa_id');
    }

    public function maydonlar(): HasMany
    {
        return $this->hasMany(YerMaydoni::class);
    }

    public function yonalishlar(): BelongsToMany
    {
        return $this->belongsToMany(FermerYonalish::class, 'fermer_yonalish', 'fermer_id', 'yonalish_id')
            ->orderBy('tartib')->orderBy('nomi');
    }

    public function rejalar(): HasMany
    {
        return $this->hasMany(FermerReja::class)->orderByDesc('yil')->orderBy('korsatkich');
    }

    public function topshiriqlar(): HasMany
    {
        return $this->hasMany(Topshiriq::class);
    }

    public function faolTopshiriqlar(): HasMany
    {
        return $this->hasMany(Topshiriq::class)->where('bajarildi', false);
    }

    public function qarzdormi(): bool
    {
        return $this->soliq_qarzi !== null && $this->soliq_qarzi > 0;
    }

    /** Fermerning to'liq ma'lumoti (mobil ilova va xarita uchun) */
    public function karta(): array
    {
        $this->loadMissing([
            'tuman:id,nomi',
            'toifa:id,nomi,rang',
            'yonalishlar:id,nomi,tartib',
            'rejalar',
            'topshiriqlar' => fn ($q) => $q->with('user:id,name')->muhimlikBoyicha(),
        ]);

        $faol = $this->topshiriqlar->where('bajarildi', false)->values();
        $bajarilgan = $this->topshiriqlar->where('bajarildi', true)->sortByDesc('bajarilgan_sana')->take(10)->values();

        return [
            'id'               => $this->id,
            'nomi'             => $this->nomi,
            'stir'             => $this->stir,
            'rahbar'           => $this->rahbar,
            'telefon'          => $this->telefon,
            'tuman'            => $this->tuman?->nomi,
            'toifa'            => $this->toifa?->nomi,
            'toifa_rang'       => $this->toifa?->rang,
            'yonalishlar'      => $this->yonalishlar->pluck('nomi')->values(),
            'izoh'             => $this->izoh,
            'soliq_qarzi'      => $this->soliq_qarzi,
            'soliq_qarzi_sana' => $this->soliq_qarzi_sana?->format('Y-m-d'),
            'joriy_yil'        => (int) now()->year,
            'rejalar'          => $this->rejalar->map(fn ($r) => $r->toApi())->values(),
            'topshiriqlar'     => $faol->concat($bajarilgan)->map(fn ($t) => $t->toApi())->values(),
            'konturlar_soni'   => $this->maydonlar()->count(),
            'jami_maydon_ga'   => round((float) $this->maydonlar()->sum('maydon_ga'), 2),
        ];
    }
}
