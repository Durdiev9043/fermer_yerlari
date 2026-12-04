<?php

namespace App\Models;

use App\Support\Ekin;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Ekin turi (ma'lumotnoma, super admin yuritadi) */
class EkinTuri extends Model
{
    protected $table = 'ekin_turlari';

    protected $fillable = ['nomi', 'rang', 'tartib', 'faol'];

    protected $casts = ['faol' => 'boolean', 'tartib' => 'integer'];

    /** So'rov davomida bir marta o'qiladi */
    private static ?Collection $kesh = null;

    public function sinflar(): HasMany
    {
        return $this->hasMany(EkinSinfi::class)->orderBy('tartib')->orderBy('id');
    }

    /** Faol ekinlar (sinflari bilan), tartib bo'yicha */
    public static function royxat(): Collection
    {
        return self::$kesh ??= self::with('sinflar')->where('faol', true)->orderBy('tartib')->orderBy('nomi')->get();
    }

    public static function keshniTozala(): void
    {
        self::$kesh = null;
    }

    /** Faol ekin nomlari */
    public static function nomlar(): array
    {
        return self::royxat()->pluck('nomi')->all();
    }

    /** id yoki nom bo'yicha topish (nom: katta-kichik harf, tutuq belgisi farqi hisobga olinmaydi) */
    public static function top(int|string|null $idYokiNom, bool $faqatFaol = true): ?self
    {
        if ($idYokiNom === null || $idYokiNom === '') {
            return null;
        }
        $hammasi = $faqatFaol ? self::royxat() : self::with('sinflar')->get();
        if (is_numeric($idYokiNom)) {
            return $hammasi->firstWhere('id', (int) $idYokiNom);
        }

        return $hammasi->first(fn ($e) => Ekin::teng($e->nomi, (string) $idYokiNom));
    }

    public function jurnalNomi(): string
    {
        return $this->nomi;
    }

    public function toApi(): array
    {
        return [
            'id'      => $this->id,
            'nomi'    => $this->nomi,
            'rang'    => $this->rang,
            'sinflar' => $this->sinflar->map(fn ($s) => ['nomi' => $s->nomi, 'narx' => $s->narx])->values(),
        ];
    }
}
