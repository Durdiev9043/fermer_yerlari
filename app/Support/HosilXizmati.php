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
     * Fermerning punktlar bo'yicha qarzi:
     *  - pulda: qarz (berilgan summa), uzildi (qarz uzish uchun topshirilgan hosil summasi), qoldiq;
     *  - hosil hisobida (qarz tonnada yozilgan bo'lsa): qarz_t, uzildi_t, qoldiq_t va sinflar bo'yicha bo'linishi.
     * @return array<int, array>
     */
    public static function punktQarzlari(int $fermerId, ?int $punktId = null): array
    {
        $qarzlar = DB::table('punkt_qarzlari')->where('fermer_id', $fermerId)
            ->when($punktId, fn ($q) => $q->where('punkt_id', $punktId))
            ->groupBy('punkt_id', 'ekin', 'sinf')
            ->selectRaw('punkt_id, ekin, sinf, SUM(summa) AS summa, SUM(COALESCE(miqdor, 0)) AS miqdor')->get();

        $uzishlar = DB::table('hosil_topshirish')->where('fermer_id', $fermerId)->where('turi', 'qarz_uzish')
            ->when($punktId, fn ($q) => $q->where('punkt_id', $punktId))
            ->groupBy('punkt_id', 'ekin', 'sinf')
            ->selectRaw('punkt_id, ekin, sinf, SUM(COALESCE(summa, 0)) AS summa, SUM(miqdor) AS miqdor')->get();

        $punktIdlar = $qarzlar->pluck('punkt_id')->merge($uzishlar->pluck('punkt_id'))->unique();
        $nomlar = DB::table('qabul_punktlari')->whereIn('id', $punktIdlar)->pluck('nomi', 'id');

        return $punktIdlar->map(function ($id) use ($qarzlar, $uzishlar, $nomlar) {
            $q = $qarzlar->where('punkt_id', $id);
            $u = $uzishlar->where('punkt_id', $id);
            $qarzT = (float) $q->sum('miqdor');
            $uzildiT = (float) $u->sum('miqdor');

            // Sinflar kesimi — faqat hosil hisobida yozilgan qarz bo'lsa
            $sinflar = [];
            if ($qarzT > 0) {
                $kalit = fn ($r) => Ekin::kalit($r->ekin) . '|' . mb_strtolower((string) $r->sinf);
                foreach ($q->where('miqdor', '>', 0) as $r) {
                    $sinflar[$kalit($r)] = ['ekin' => $r->ekin, 'sinf' => $r->sinf, 'qarz_t' => (float) $r->miqdor, 'uzildi_t' => 0.0];
                }
                foreach ($u as $r) {
                    $k = $kalit($r);
                    $sinflar[$k] ??= ['ekin' => $r->ekin, 'sinf' => $r->sinf, 'qarz_t' => 0.0, 'uzildi_t' => 0.0];
                    $sinflar[$k]['uzildi_t'] += (float) $r->miqdor;
                }
                $sinflar = array_values(array_map(fn ($x) => $x + ['qoldiq_t' => round($x['qarz_t'] - $x['uzildi_t'], 3)], $sinflar));
            }

            return [
                'punkt_id' => (int) $id,
                'punkt'    => $nomlar[$id] ?? '—',
                'ekin'     => $q->pluck('ekin')->filter()->unique()->implode(', ') ?: null,
                'qarz'     => round((float) $q->sum('summa'), 2),
                'uzildi'   => round((float) $u->sum('summa'), 2),
                'qoldiq'   => round((float) $q->sum('summa') - (float) $u->sum('summa'), 2),
                'qarz_t'   => round($qarzT, 3),
                'uzildi_t' => round($uzildiT, 3),
                'qoldiq_t' => $qarzT > 0 ? round($qarzT - $uzildiT, 3) : 0.0,
                'sinflar'  => $sinflar,
            ];
        })->sortByDesc('qoldiq')->values()->all();
    }

    /** Qarz berilgandagi o'rtacha narx (shu punkt, ekin va sinf bo'yicha) — qarz uzishda narx kiritilmasa ishlatiladi */
    public static function qarzNarxi(int $fermerId, int $punktId, int $ekinTuriId, ?string $sinf): ?float
    {
        $r = DB::table('punkt_qarzlari')->where('fermer_id', $fermerId)->where('punkt_id', $punktId)
            ->where('ekin_turi_id', $ekinTuriId)->where('miqdor', '>', 0)
            ->when($sinf !== null, fn ($q) => $q->where('sinf', $sinf))
            ->selectRaw('SUM(summa) AS s, SUM(miqdor) AS m')->first();

        return $r && $r->m > 0 ? round($r->s / $r->m, 2) : null;
    }

    /** Fermerning shu yildagi topshirgan hosili ekinlar bo'yicha: jami, pullik, qarz uzish */
    public static function yillikJami(int $fermerId, int $yil): array
    {
        $qatorlar = HosilTopshirish::where('fermer_id', $fermerId)->whereYear('sana', $yil)->toBase()
            ->selectRaw("ekin, sinf,
                         SUM(miqdor) AS jami,
                         SUM(CASE WHEN turi = 'pullik' THEN miqdor ELSE 0 END) AS pullik,
                         SUM(CASE WHEN turi = 'qarz_uzish' THEN miqdor ELSE 0 END) AS qarz_uzish,
                         COALESCE(SUM(summa), 0) AS summa,
                         COUNT(*) AS marta")
            ->groupBy('ekin', 'sinf')->get();

        return $qatorlar->groupBy('ekin')->map(fn ($g, $ekin) => [
            'ekin'       => $ekin,
            'jami'       => round((float) $g->sum('jami'), 3),
            'pullik'     => round((float) $g->sum('pullik'), 3),
            'qarz_uzish' => round((float) $g->sum('qarz_uzish'), 3),
            'summa'      => round((float) $g->sum('summa'), 2),
            'marta'      => (int) $g->sum('marta'),
            'sinflar'    => $g->whereNotNull('sinf')->sortBy('sinf')->map(fn ($r) => [
                'sinf'       => $r->sinf,
                'jami'       => round((float) $r->jami, 3),
                'pullik'     => round((float) $r->pullik, 3),
                'qarz_uzish' => round((float) $r->qarz_uzish, 3),
                'summa'      => round((float) $r->summa, 2),
            ])->values()->all(),
        ])->sortByDesc('jami')->values()->all();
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
