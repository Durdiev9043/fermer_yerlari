<?php

namespace App\Models;

use App\Models\Concerns\TumanBoyicha;
use App\Support\Geo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Yer maydoni = bitta kontur.
 * Kontur raqami hujjatlardan oldindan kiritilishi mumkin (chegara = NULL),
 * chegarasi keyin xaritada chiziladi yoki GeoJSON'dan import qilinadi.
 */
class YerMaydoni extends Model
{
    use TumanBoyicha;

    protected $table = 'yer_maydonlari';

    protected $fillable = [
        'tuman_id', 'kontur_raqami', 'massiv', 'fermer_id', 'ekin_turi',
        'hujjat_maydon_ga', 'ijara_boshi', 'ijara_oxiri', 'izoh',
    ];

    protected $hidden = ['chegara', 'geojson', 'min_lng', 'min_lat', 'max_lng', 'max_lat'];

    protected $casts = [
        'ijara_boshi'      => 'date:Y-m-d',
        'ijara_oxiri'      => 'date:Y-m-d',
        'maydon_ga'        => 'float',
        'hujjat_maydon_ga' => 'float',
    ];

    /** Ro'yxatlar uchun: geometriyasiz, faqat "chizilgan" belgisi bilan */
    public const USTUNLAR = [
        'id', 'tuman_id', 'kontur_raqami', 'massiv', 'fermer_id', 'ekin_turi',
        'hujjat_maydon_ga', 'maydon_ga', 'ijara_boshi', 'ijara_oxiri', 'izoh',
        'created_at', 'updated_at',
    ];

    public static array $xabarlar = [
        'kontur_raqami.unique' => 'Bu tumanda shu kontur raqami allaqachon mavjud.',
        'fermer_id.exists'     => 'Tanlangan fermer shu tumanga tegishli emas.',
    ];

    // ---------- Aloqalar ----------

    public function fermer(): BelongsTo
    {
        return $this->belongsTo(Fermer::class);
    }

    public function tuman(): BelongsTo
    {
        return $this->belongsTo(Tuman::class);
    }

    /** Yillar bo'yicha ekilgan ekinlar */
    public function ekinlar(): HasMany
    {
        return $this->hasMany(KonturEkin::class, 'yer_maydoni_id');
    }

    /** Shu yil ekilgan ekinlar */
    public function buYilEkinlar(): HasMany
    {
        return $this->ekinlar()->where('yil', now()->year)->orderBy('id');
    }

    /** "Ekin turi" maydoni o'zgarsa yoki kontur boshqa fermerga o'tsa — kontur ekinlari va rejalar moslanadi */
    protected static function booted(): void
    {
        static::saved(function (YerMaydoni $m) {
            if ($m->wasRecentlyCreated ? filled($m->ekin_turi) : $m->wasChanged('ekin_turi')) {
                \App\Support\KonturEkinXizmati::ekinTuridan($m);
            }
            if (! $m->wasRecentlyCreated && $m->wasChanged('fermer_id')) {
                \App\Support\KonturEkinXizmati::egasiOzgardi($m, $m->getOriginal('fermer_id'));
            }
        });
        static::deleted(function (YerMaydoni $m) {
            \App\Support\HosilXizmati::rejaniYangila($m->fermer_id, (int) now()->year);
        });
    }

    public function tarix(): HasMany
    {
        return $this->hasMany(EgalikTarixi::class, 'yer_maydoni_id');
    }

    /** Xarita uchun fermer ma'lumotlari (+ bajarilmagan topshiriqlar soni) bilan yuklash: ->with(YerMaydoni::fermerBilan()) */
    public static function fermerBilan(): array
    {
        return [
            'tuman:id,nomi',
            'buYilEkinlar:id,yer_maydoni_id,ekin,navi,maydon_ga',
            'fermer' => fn ($q) => $q->select('id', 'nomi', 'stir', 'rahbar', 'telefon', 'soliq_qarzi', 'toifa_id')
                ->with(['toifa:id,nomi,rang', 'yonalishlar:id,nomi,tartib'])
                ->withCount(['topshiriqlar as faol_topshiriq_count' => fn ($t) => $t->where('bajarildi', false)]),
        ];
    }

    // ---------- Scope'lar ----------

    public function scopeYengil(Builder $q): Builder
    {
        return $q->select(array_map(fn ($u) => 'yer_maydonlari.' . $u, self::USTUNLAR))
                 ->selectRaw('(yer_maydonlari.chegara IS NOT NULL) AS chizilgan');
    }


    // ---------- Validatsiya ----------

    public static function qoidalar(?int $tumanId, ?int $id = null): array
    {
        return [
            'tuman_id'         => 'required|integer|exists:tumanlar,id',
            'kontur_raqami'    => [
                'required', 'string', 'max:50',
                Rule::unique('yer_maydonlari', 'kontur_raqami')->where('tuman_id', $tumanId)->ignore($id),
            ],
            'massiv'           => 'nullable|string|max:255',
            'fermer_id'        => ['nullable', Rule::exists('fermerlar', 'id')->where('tuman_id', $tumanId)],
            'ekin_turi'        => ['nullable', 'string', 'max:100', \App\Support\Ekin::qoida()],
            'hujjat_maydon_ga' => 'nullable|numeric|min:0|max:100000',
            'ijara_boshi'      => 'nullable|date',
            'ijara_oxiri'      => 'nullable|date|after_or_equal:ijara_boshi',
            'izoh'             => 'nullable|string|max:1000',
        ];
    }

    // ---------- Geometriya ----------

    public function chizilganmi(): bool
    {
        if (array_key_exists('chizilgan', $this->attributes)) {
            return (bool) $this->attributes['chizilgan'];
        }

        return ($this->attributes['chegara'] ?? null) !== null;
    }

    /**
     * Chegarani o'rnatish ($multi — Geo::normalla() natijasi).
     * Maydon PHP'da hisoblanadi, MySQL'ga geometriya (kesishishlarni tekshirish uchun) va GeoJSON (xarita uchun) yoziladi.
     */
    public function chegaraniOrnat(array $multi): void
    {
        [$this->min_lng, $this->min_lat, $this->max_lng, $this->max_lat] = Geo::bbox($multi);
        $this->geojson   = Geo::geojson($multi);
        $this->maydon_ga = Geo::maydonGa($multi);
        $this->chegara   = DB::raw('ST_GeomFromText(' . DB::getPdo()->quote(Geo::wkt($multi)) . ', 0)');
    }

    /** Faqat chegarani o'chirish (yozuv qoladi) */
    public function konturniOchir(): void
    {
        DB::table('yer_maydonlari')->where('id', $this->id)->update([
            'chegara' => null, 'geojson' => null, 'maydon_ga' => null,
            'min_lng' => null, 'min_lat' => null, 'max_lng' => null, 'max_lat' => null,
            'updated_at' => now(),
        ]);
    }

    /** Berilgan kontur qaysi mavjud konturlar bilan kesishadi (0.001 ga dan katta) */
    public static function kesishmalar(array $multi, ?int $istisnoId = null): array
    {
        [$x1, $y1, $x2, $y2] = Geo::bbox($multi);
        [$kx, $ky] = Geo::masshtab(($y1 + $y2) / 2);
        $wkt = Geo::wkt($multi);

        $sql = 'SELECT m.id, m.kontur_raqami, t.nomi AS tuman, f.nomi AS fermer, %s AS kv
                FROM yer_maydonlari m
                JOIN (SELECT ST_GeomFromText(?, 0) AS geom) g
                JOIN tumanlar t ON t.id = m.tuman_id
                LEFT JOIN fermerlar f ON f.id = m.fermer_id
                WHERE m.chegara IS NOT NULL AND m.id <> ?
                  AND m.max_lng >= ? AND m.min_lng <= ? AND m.max_lat >= ? AND m.min_lat <= ?
                  AND ST_Intersects(m.chegara, g.geom) AND NOT ST_Touches(m.chegara, g.geom)';
        $param = [$wkt, $istisnoId ?? 0, $x1, $x2, $y1, $y2];

        try {
            $qatorlar = DB::select(sprintf($sql, 'ST_Area(ST_Intersection(m.chegara, g.geom))'), $param);
        } catch (QueryException) {
            // Eski MySQL versiyalarida ST_Intersection ishlamasa — faqat kesishish faktini ko'rsatamiz
            $qatorlar = DB::select(sprintf($sql, 'NULL'), $param);
        }

        $natija = [];
        foreach ($qatorlar as $q) {
            // Kv. gradusni gektarga o'tkazish (kontur joylashgan kenglik bo'yicha)
            $q->kesishma_ga = $q->kv === null ? null : round((float) $q->kv * $kx * $ky / 10000, 4);
            unset($q->kv);
            if ($q->kesishma_ga === null || $q->kesishma_ga > 0.001) {
                $natija[] = $q;
            }
        }
        usort($natija, fn ($a, $b) => ($b->kesishma_ga ?? 0) <=> ($a->kesishma_ga ?? 0));

        return $natija;
    }

    // ---------- Egalik tarixi ----------

    /** Fermer almashgan bo'lsa: eski yozuvni yopish, yangisini ochish */
    public function tarixniYangila(?int $eskiFermerId): void
    {
        if ((int) $eskiFermerId === (int) $this->fermer_id) {
            return;
        }

        $this->tarix()->whereNull('gacha')->update(['gacha' => today()]);

        if ($this->fermer_id) {
            $this->tarix()->create([
                'fermer_id' => $this->fermer_id,
                'dan'       => today(),
                'user_id'   => auth()->id(),
            ]);
        }
    }
}
