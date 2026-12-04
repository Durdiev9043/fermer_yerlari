<?php

namespace App\Support;

use App\Models\FermerReja;
use App\Models\HosilTopshirish;
use App\Models\PunktQarzi;
use Illuminate\Support\Facades\DB;
use App\Support\Ekin;

/** Hosil topshirish bo'yicha hisob-kitoblar */
class HosilXizmati
{
    /**
     * Fermerning punktlar bo'yicha qarzi: berilgan qarz, qarz uzish uchun topshirilgan hosil summasi, qoldiq.
     * $punktId berilsa — faqat shu punkt.
     */
    public static function punktQarzlari(int $fermerId, ?int $punktId = null): array
    {
        $qarzlar = PunktQarzi::where('fermer_id', $fermerId)
            ->when($punktId, fn ($q) => $q->where('punkt_id', $punktId))
            ->groupBy('punkt_id')->selectRaw('punkt_id, SUM(summa) AS qarz')->pluck('qarz', 'punkt_id');

        $uzildi = HosilTopshirish::where('fermer_id', $fermerId)->where('turi', 'qarz_uzish')
            ->when($punktId, fn ($q) => $q->where('punkt_id', $punktId))
            ->groupBy('punkt_id')->selectRaw('punkt_id, SUM(COALESCE(summa, 0)) AS uzildi')->pluck('uzildi', 'punkt_id');

        $punktIdlar = $qarzlar->keys()->merge($uzildi->keys())->unique();
        $nomlar = DB::table('qabul_punktlari')->whereIn('id', $punktIdlar)->pluck('nomi', 'id');

        return $punktIdlar->map(fn ($id) => [
            'punkt_id' => (int) $id,
            'punkt'    => $nomlar[$id] ?? '—',
            'qarz'     => round((float) ($qarzlar[$id] ?? 0), 2),
            'uzildi'   => round((float) ($uzildi[$id] ?? 0), 2),
            'qoldiq'   => round((float) ($qarzlar[$id] ?? 0) - (float) ($uzildi[$id] ?? 0), 2),
        ])->sortByDesc('qoldiq')->values()->all();
    }

    /** Fermerning shu yildagi topshirgan hosili ekinlar bo'yicha: jami, pullik, qarz uzish */
    public static function yillikJami(int $fermerId, int $yil): array
    {
        return HosilTopshirish::where('fermer_id', $fermerId)->whereYear('sana', $yil)->toBase()
            ->selectRaw("ekin,
                         SUM(miqdor) AS jami,
                         SUM(CASE WHEN turi = 'pullik' THEN miqdor ELSE 0 END) AS pullik,
                         SUM(CASE WHEN turi = 'qarz_uzish' THEN miqdor ELSE 0 END) AS qarz_uzish,
                         COALESCE(SUM(summa), 0) AS summa,
                         COUNT(*) AS marta")
            ->groupBy('ekin')->orderByDesc('jami')->get()
            ->map(fn ($r) => [
                'ekin'       => $r->ekin,
                'jami'       => round((float) $r->jami, 3),
                'pullik'     => round((float) $r->pullik, 3),
                'qarz_uzish' => round((float) $r->qarz_uzish, 3),
                'summa'      => round((float) $r->summa, 2),
                'marta'      => (int) $r->marta,
            ])->values()->all();
    }

    /**
     * Fermerning shu yildagi rejalarini avtomatik hisoblash ($ekin berilsa — faqat shu ekin bo'yicha).
     * Reja nomi ekin nomi bilan solishtiriladi (Bug'doy = bug‘doy = BUGʻDOY).
     */
    public static function rejaniYangila(?int $fermerId, int $yil, ?string $ekin = null): void
    {
        if (! $fermerId) {
            return;
        }
        FermerReja::where('fermer_id', $fermerId)->where('yil', $yil)->get()
            ->filter(fn ($r) => $ekin === null || Ekin::teng($r->korsatkich, $ekin))
            ->each(fn ($r) => self::bittaReja($r));
    }

    /**
     * Bitta rejaning "bajarildi" qiymati:
     *  - birligi tonna / sentner / kg — shu yili punktlarga topshirilgan shu ekin hosili (pullik + qarz uzish);
     *  - birligi ga — shu yili konturlarga shu ekin ekilgan maydon.
     * Avtomatik qiymat bo'lmasa — qo'lda kiritilgan qiymatga tegilmaydi.
     */
    public static function bittaReja(FermerReja $reja): void
    {
        $birlik = mb_strtolower(trim((string) $reja->birlik));
        $koeffitsient = match ($birlik) {
            'tonna', 't', 'тонна'                  => 1.0,
            'sentner', 's', 'ц', 'центнер'         => 10.0,
            'kg', 'кг'                             => 1000.0,
            default                                => null,
        };

        if ($koeffitsient !== null) {
            $tonna = HosilTopshirish::where('fermer_id', $reja->fermer_id)->whereYear('sana', $reja->yil)->toBase()
                ->selectRaw('ekin, SUM(miqdor) AS jami')->groupBy('ekin')->get()
                ->filter(fn ($h) => Ekin::teng($h->ekin, $reja->korsatkich))->sum('jami');
            $qiymat = $tonna > 0 ? round($tonna * $koeffitsient, 2) : null;
        } elseif (in_array($birlik, ['ga', 'gektar', 'га'], true)) {
            $ga = self::ekilganGa($reja->fermer_id, $reja->yil, $reja->korsatkich);
            $qiymat = $ga > 0 ? round($ga, 2) : null;
        } else {
            return;
        }

        if ($qiymat !== null) {
            if ($reja->bajarildi !== $qiymat || ! $reja->hosildan) {
                $reja->forceFill(['bajarildi' => $qiymat, 'hosildan' => true])->save();
            }
        } elseif ($reja->hosildan) {
            $reja->forceFill(['bajarildi' => null, 'hosildan' => false])->save();
        }
    }

    /** Fermer shu yili shu ekinni necha gektarga ekkan (kontur ekinlari bo'yicha) */
    public static function ekilganGa(int $fermerId, int $yil, string $ekin): float
    {
        return (float) self::ekinMaydonlari($fermerId, $yil)
            ->filter(fn ($r) => Ekin::teng($r['ekin'], $ekin))->sum('ga');
    }

    /** Fermerning shu yilgi ekinlari: [{ekin, ga, konturlar}] */
    public static function ekinMaydonlari(int $fermerId, int $yil): \Illuminate\Support\Collection
    {
        return DB::table('kontur_ekinlari as ke')
            ->join('yer_maydonlari as ym', 'ym.id', '=', 'ke.yer_maydoni_id')
            ->where('ke.fermer_id', $fermerId)->where('ke.yil', $yil)
            ->selectRaw('ke.ekin, SUM(COALESCE(ke.maydon_ga, ym.maydon_ga, ym.hujjat_maydon_ga, 0)) AS ga, COUNT(DISTINCT ke.yer_maydoni_id) AS konturlar')
            ->groupBy('ke.ekin')->orderByDesc('ga')->get()
            ->map(fn ($r) => ['ekin' => $r->ekin, 'ga' => round((float) $r->ga, 2), 'konturlar' => (int) $r->konturlar]);
    }
}
