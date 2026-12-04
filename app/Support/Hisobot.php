<?php

namespace App\Support;

use App\Models\EkinTuri;
use App\Models\Fermer;
use App\Models\FermerReja;
use App\Models\User;
use App\Models\YerMaydoni;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use App\Support\Ekin;

/**
 * Jadvalli hisobotlar (sayt va mobil ilova uchun umumiy).
 * Hammasi foydalanuvchi hududi bo'yicha cheklanadi; $tumanId berilsa — faqat shu tuman.
 */
class Hisobot
{
    public function __construct(private User $u, private ?int $tumanId = null)
    {
    }

    /** Hisobotlarning hammasi bitta massivda */
    public function hammasi(?int $yil = null, ?string $rejaEkin = null, ?string $rejaHolat = null): array
    {
        return [
            'ekinlar'    => $this->ekinlar($yil),
            'toifalar'   => $this->toifalar(),
            'rejalar'    => $this->rejalar($yil, $rejaEkin, $rejaHolat),
            'qarzdorlik' => $this->qarzdorlik(),
        ];
    }

    /**
     * Ekin turlari bo'yicha yillik hisobot:
     * ekilgan maydon (kontur ekinlaridan), reja (tonnaga o'girilgan va ga), topshirilgan hosil (pullik / qarz uzish),
     * reja bajarilishi foizi va hosildorlik (s/ga).
     */
    public function ekinlar(?int $yil = null): array
    {
        $yil ??= (int) now()->year;
        $ids = $this->u->ruxsatliTumanIdlar();
        $hudud = fn ($q, string $ustun) => $q
            ->when($ids !== null, fn ($q) => $q->whereIn($ustun, $ids))
            ->when($this->tumanId, fn ($q) => $q->where($ustun, $this->tumanId));

        $qatorlar = []; // Ekin::kalit => qator
        $qator = function (string $ekin) use (&$qatorlar) {
            $k = Ekin::kalit($ekin);
            if (! isset($qatorlar[$k])) {
                $tur = EkinTuri::top($ekin, false);
                $qatorlar[$k] = [
                    'ekin' => $tur?->nomi ?? $ekin, 'rang' => $tur?->rang, 'tartib' => $tur?->tartib ?? 9999,
                    'konturlar' => 0, 'fermerlar' => 0, 'xarita_ga' => 0.0, 'hujjat_ga' => 0.0,
                    'reja_ga' => 0.0, 'reja_t' => 0.0, 'reja_fermerlar' => 0,
                    'topshirildi_t' => 0.0, 'pullik_t' => 0.0, 'qarz_uzish_t' => 0.0, 'summa' => 0.0, 'topshirganlar' => 0,
                ];
            }

            return $k;
        };

        // 1) Ekilgan maydon
        $ekilgan = $hudud(DB::table('kontur_ekinlari as ke')->join('yer_maydonlari as ym', 'ym.id', '=', 'ke.yer_maydoni_id')
            ->where('ke.yil', $yil), 'ke.tuman_id')
            ->selectRaw("ke.ekin,
                         COUNT(DISTINCT ke.yer_maydoni_id) AS konturlar,
                         COUNT(DISTINCT ke.fermer_id) AS fermerlar,
                         COALESCE(SUM(COALESCE(ke.maydon_ga, ym.maydon_ga)), 0) AS xarita_ga,
                         COALESCE(SUM(COALESCE(ke.maydon_ga, ym.hujjat_maydon_ga)), 0) AS hujjat_ga")
            ->groupBy('ke.ekin')->get();
        foreach ($ekilgan as $r) {
            $k = $qator($r->ekin);
            $qatorlar[$k]['konturlar'] += (int) $r->konturlar;
            $qatorlar[$k]['fermerlar'] += (int) $r->fermerlar;
            $qatorlar[$k]['xarita_ga'] += (float) $r->xarita_ga;
            $qatorlar[$k]['hujjat_ga'] += (float) $r->hujjat_ga;
        }

        // 2) Yillik reja (tonna/sentner/kg → tonna; ga alohida)
        $rejalar = $hudud(DB::table('fermer_rejalar as r')->join('fermerlar as f', 'f.id', '=', 'r.fermer_id')
            ->where('r.yil', $yil), 'f.tuman_id')
            ->selectRaw('r.korsatkich, r.birlik, SUM(r.reja) AS reja, COUNT(DISTINCT r.fermer_id) AS fermerlar')
            ->groupBy('r.korsatkich', 'r.birlik')->get();
        foreach ($rejalar as $r) {
            $b = mb_strtolower(trim((string) $r->birlik));
            $bolish = match ($b) { 'tonna', 't', 'тонна' => 1, 'sentner', 's', 'ц', 'центнер' => 10, 'kg', 'кг' => 1000, default => null };
            if ($bolish === null && ! in_array($b, ['ga', 'gektar', 'га'], true)) {
                continue; // boshqa birlikdagi rejalar bu hisobotga kirmaydi
            }
            $k = $qator($r->korsatkich);
            if ($bolish !== null) {
                $qatorlar[$k]['reja_t'] += (float) $r->reja / $bolish;
                $qatorlar[$k]['reja_fermerlar'] = max($qatorlar[$k]['reja_fermerlar'], (int) $r->fermerlar);
            } else {
                $qatorlar[$k]['reja_ga'] += (float) $r->reja;
            }
        }

        // 3) Shu yili topshirilgan hosil
        $hosil = $hudud(DB::table('hosil_topshirish as h')->whereYear('h.sana', $yil), 'h.tuman_id')
            ->selectRaw("h.ekin,
                         COALESCE(SUM(h.miqdor), 0) AS t,
                         COALESCE(SUM(CASE WHEN h.turi = 'pullik' THEN h.miqdor ELSE 0 END), 0) AS pullik,
                         COALESCE(SUM(CASE WHEN h.turi = 'qarz_uzish' THEN h.miqdor ELSE 0 END), 0) AS qarz_uzish,
                         COALESCE(SUM(h.summa), 0) AS summa,
                         COUNT(DISTINCT h.fermer_id) AS fermerlar")
            ->groupBy('h.ekin')->get();
        foreach ($hosil as $r) {
            $k = $qator($r->ekin);
            $qatorlar[$k]['topshirildi_t'] += (float) $r->t;
            $qatorlar[$k]['pullik_t'] += (float) $r->pullik;
            $qatorlar[$k]['qarz_uzish_t'] += (float) $r->qarz_uzish;
            $qatorlar[$k]['summa'] += (float) $r->summa;
            $qatorlar[$k]['topshirganlar'] += (int) $r->fermerlar;
        }

        $tayyor = fn (array $q) => $q + [
            'foiz'        => $q['reja_t'] > 0 ? round($q['topshirildi_t'] / $q['reja_t'] * 100, 1) : null,
            'ekilgan_foiz' => $q['reja_ga'] > 0 ? round(($q['hujjat_ga'] ?: $q['xarita_ga']) / $q['reja_ga'] * 100, 1) : null,
            'hosildorlik' => ($q['hujjat_ga'] ?: $q['xarita_ga']) > 0 && $q['topshirildi_t'] > 0
                ? round($q['topshirildi_t'] * 10 / ($q['hujjat_ga'] ?: $q['xarita_ga']), 1) : null, // s/ga
        ];
        $yaxlitla = function (array $q) {
            foreach (['xarita_ga', 'hujjat_ga', 'reja_ga', 'summa'] as $k) {
                $q[$k] = round($q[$k], 2);
            }
            foreach (['reja_t', 'topshirildi_t', 'pullik_t', 'qarz_uzish_t'] as $k) {
                $q[$k] = round($q[$k], 3);
            }

            return $q;
        };

        $natija = collect($qatorlar)->sortBy([['tartib', 'asc'], ['ekin', 'asc']])
            ->map(fn ($q) => $yaxlitla($tayyor($q)))->values()->all();

        // Ekin yozilmagan konturlar
        $belgisiz = YerMaydoni::ruxsatli($this->u)
            ->when($this->tumanId, fn ($q) => $q->where('yer_maydonlari.tuman_id', $this->tumanId))
            ->whereNotExists(fn ($q) => $q->from('kontur_ekinlari as ke')->whereColumn('ke.yer_maydoni_id', 'yer_maydonlari.id')->where('ke.yil', $yil))
            ->toBase()
            ->selectRaw('COUNT(*) AS konturlar, COUNT(DISTINCT fermer_id) AS fermerlar, COALESCE(SUM(maydon_ga), 0) AS xarita_ga, COALESCE(SUM(hujjat_maydon_ga), 0) AS hujjat_ga')
            ->first();

        // Jami (fermerlar soni ekinlar bo'yicha qo'shilmaydi — bir fermer bir necha ekin ekishi mumkin)
        $jami = ['konturlar' => 0, 'xarita_ga' => 0.0, 'hujjat_ga' => 0.0, 'reja_ga' => 0.0, 'reja_t' => 0.0,
                 'topshirildi_t' => 0.0, 'pullik_t' => 0.0, 'qarz_uzish_t' => 0.0, 'summa' => 0.0];
        foreach ($natija as $q) {
            foreach ($jami as $k => $v) {
                $jami[$k] += $q[$k];
            }
        }
        $rejaliTopshirildi = array_sum(array_map(fn ($q) => $q['reja_t'] > 0 ? $q['topshirildi_t'] : 0, $natija));
        $maydonliTopshirildi = array_sum(array_map(fn ($q) => ($q['hujjat_ga'] ?: $q['xarita_ga']) > 0 ? $q['topshirildi_t'] : 0, $natija));
        $hosilliGa = array_sum(array_map(fn ($q) => $q['topshirildi_t'] > 0 ? ($q['hujjat_ga'] ?: $q['xarita_ga']) : 0, $natija));
        $jami = $yaxlitla($jami + ['tartib' => 0]) + [
            'foiz'        => $jami['reja_t'] > 0 ? round($rejaliTopshirildi / $jami['reja_t'] * 100, 1) : null,
            'hosildorlik' => $hosilliGa > 0 ? round($maydonliTopshirildi * 10 / $hosilliGa, 1) : null,
        ];
        unset($jami['tartib']);

        return [
            'yil'       => $yil,
            'qatorlar'  => $natija,
            'belgisiz'  => [
                'konturlar' => (int) ($belgisiz->konturlar ?? 0),
                'fermerlar' => (int) ($belgisiz->fermerlar ?? 0),
                'xarita_ga' => round((float) ($belgisiz->xarita_ga ?? 0), 2),
                'hujjat_ga' => round((float) ($belgisiz->hujjat_ga ?? 0), 2),
            ],
            'jami'      => $jami,
        ];
    }

    /** Fermer toifalari bo'yicha: fermerlar, konturlar, maydon, qarzdorlar */
    public function toifalar(): array
    {
        $konturlar = DB::table('yer_maydonlari')
            ->selectRaw('fermer_id, COUNT(*) AS kon, COALESCE(SUM(maydon_ga), 0) AS ga')
            ->whereNotNull('fermer_id')
            ->groupBy('fermer_id');

        $q = Fermer::ruxsatli($this->u)
            ->when($this->tumanId, fn ($q) => $q->where('fermerlar.tuman_id', $this->tumanId))
            ->leftJoin('fermer_toifalari as ft', 'ft.id', '=', 'fermerlar.toifa_id')
            ->leftJoin('tumanlar as tt', 'tt.id', '=', 'ft.tuman_id')
            ->leftJoinSub($konturlar, 'm', 'm.fermer_id', '=', 'fermerlar.id')
            ->toBase()
            ->selectRaw("COALESCE(MAX(ft.nomi), 'Toifasiz') AS toifa,
                         MAX(ft.rang) AS rang,
                         MAX(tt.nomi) AS toifa_tumani,
                         COUNT(*) AS fermerlar,
                         COALESCE(SUM(m.kon), 0) AS konturlar,
                         COALESCE(SUM(m.ga), 0) AS ga,
                         SUM(CASE WHEN fermerlar.soliq_qarzi > 0 THEN 1 ELSE 0 END) AS qarzdorlar,
                         COALESCE(SUM(fermerlar.soliq_qarzi), 0) AS qarz")
            ->groupBy('ft.id')
            ->orderByRaw('MAX(ft.tartib) IS NULL, MAX(ft.tartib), COUNT(*) DESC');

        return ['qatorlar' => $this->sonlar($q->get(), ['fermerlar', 'konturlar', 'qarzdorlar'], ['ga', 'qarz'])];
    }

    /** Reja bajarilishi: ko'rsatkichlar kesimida jami va fermerlar ro'yxati (eng pastdan) */
    /**
     * Reja bajarilishi. $ekin — faqat shu ekin (ko'rsatkich) bo'yicha; $holat — bajargan | bajarmagan | kiritilmagan.
     * guruhlar — har bir ekin (va birlik) uchun alohida: jami reja, bajarildi, foiz, fermerlar soni va fermerlar ro'yxati.
     */
    public function rejalar(?int $yil = null, ?string $ekin = null, ?string $holat = null): array
    {
        $asos = fn () => $this->rejaSorovi();

        $yillar = $asos()->distinct()->orderByDesc('fermer_rejalar.yil')->pluck('fermer_rejalar.yil')
            ->map(fn ($y) => (int) $y)->values()->all();
        $yil ??= $yillar[0] ?? (int) now()->year;

        // Shu yildagi ekinlar (filtr uchun) va tanlangan ekinning bazadagi yozilishlari
        $nomlar = $asos()->where('fermer_rejalar.yil', $yil)->distinct()->pluck('fermer_rejalar.korsatkich');
        $ekinlar = $nomlar->map(fn ($n) => Ekin::rasmiy($n))->unique(fn ($n) => Ekin::kalit($n))
            ->sortBy(fn ($n) => [EkinTuri::top($n, false)?->tartib ?? 9999, $n])->values()->all();
        $ekin = $ekin !== null && trim($ekin) !== '' ? Ekin::rasmiy($ekin) : null;
        $tanlangan = $ekin === null ? null : $nomlar->filter(fn ($n) => Ekin::teng($n, $ekin))->values()->all();
        $filtr = fn ($q) => $q->where('fermer_rejalar.yil', $yil)
            ->when($tanlangan !== null, fn ($q) => $q->whereIn('fermer_rejalar.korsatkich', $tanlangan ?: ['—']));

        $korsatkichlar = $filtr($asos())
            ->selectRaw("fermer_rejalar.korsatkich, fermer_rejalar.birlik,
                         COUNT(DISTINCT fermer_rejalar.fermer_id) AS fermerlar,
                         COALESCE(SUM(fermer_rejalar.reja), 0) AS reja,
                         COALESCE(SUM(fermer_rejalar.bajarildi), 0) AS bajarildi,
                         COALESCE(SUM(CASE WHEN fermer_rejalar.bajarildi IS NOT NULL THEN fermer_rejalar.reja END), 0) AS reja_kiritilgan,
                         SUM(CASE WHEN fermer_rejalar.bajarildi IS NOT NULL AND fermer_rejalar.bajarildi >= fermer_rejalar.reja THEN 1 ELSE 0 END) AS bajarganlar,
                         SUM(CASE WHEN fermer_rejalar.bajarildi IS NOT NULL AND fermer_rejalar.bajarildi < fermer_rejalar.reja THEN 1 ELSE 0 END) AS bajarmaganlar,
                         SUM(CASE WHEN fermer_rejalar.bajarildi IS NULL THEN 1 ELSE 0 END) AS kiritilmagan")
            ->groupBy('fermer_rejalar.korsatkich', 'fermer_rejalar.birlik')
            ->orderBy('fermer_rejalar.korsatkich')
            ->get()
            ->map(fn ($r) => [
                'korsatkich'    => $r->korsatkich,
                'birlik'        => $r->birlik,
                'fermerlar'     => (int) $r->fermerlar,
                'reja'          => round((float) $r->reja, 2),
                'bajarildi'     => round((float) $r->bajarildi, 2),
                // Foiz faqat bajarilishi kiritilgan rejalar bo'yicha
                'foiz'          => (float) $r->reja_kiritilgan > 0 ? round($r->bajarildi * 100 / $r->reja_kiritilgan, 1) : null,
                'bajarganlar'   => (int) $r->bajarganlar,
                'bajarmaganlar' => (int) $r->bajarmaganlar,
                'kiritilmagan'  => (int) $r->kiritilmagan,
            ])->values()->all();

        $fermerlar = $filtr($asos())
            ->leftJoin('tumanlar', 'tumanlar.id', '=', 'fermerlar.tuman_id')
            ->when($holat === 'bajargan', fn ($q) => $q->whereNotNull('fermer_rejalar.bajarildi')->whereColumn('fermer_rejalar.bajarildi', '>=', 'fermer_rejalar.reja'))
            ->when($holat === 'bajarmagan', fn ($q) => $q->whereNotNull('fermer_rejalar.bajarildi')->whereColumn('fermer_rejalar.bajarildi', '<', 'fermer_rejalar.reja'))
            ->when($holat === 'kiritilmagan', fn ($q) => $q->whereNull('fermer_rejalar.bajarildi'))
            ->select('fermerlar.id AS fermer_id', 'fermerlar.nomi AS fermer', 'tumanlar.nomi AS tuman',
                     'fermer_rejalar.korsatkich', 'fermer_rejalar.birlik', 'fermer_rejalar.reja', 'fermer_rejalar.bajarildi', 'fermer_rejalar.hosildan')
            ->selectRaw('CASE WHEN fermer_rejalar.bajarildi IS NULL OR fermer_rejalar.reja = 0 THEN NULL
                              ELSE ROUND(fermer_rejalar.bajarildi * 100 / fermer_rejalar.reja, 1) END AS foiz')
            ->orderByRaw('foiz IS NULL, foiz')
            ->limit(3000)
            ->get()
            ->map(fn ($r) => [
                'fermer_id'  => (int) $r->fermer_id,
                'fermer'     => $r->fermer,
                'tuman'      => $r->tuman,
                'korsatkich' => Ekin::rasmiy($r->korsatkich),
                'birlik'     => $r->birlik,
                'reja'       => (float) $r->reja,
                'bajarildi'  => $r->bajarildi === null ? null : (float) $r->bajarildi,
                'foiz'       => $r->foiz === null ? null : (float) $r->foiz,
                'avtomatik'  => (bool) $r->hosildan,
            ])->values();

        // Har bir ekin (va birlik) uchun alohida hisob
        $guruhlar = $fermerlar->groupBy(fn ($r) => $r['korsatkich'] . '|' . $r['birlik'])
            ->map(function ($g) {
                $kiritilgan = $g->whereNotNull('bajarildi');
                $rejaK = $kiritilgan->sum('reja');

                return [
                    'korsatkich'    => $g->first()['korsatkich'],
                    'birlik'        => $g->first()['birlik'],
                    'fermerlar'     => $g->pluck('fermer_id')->unique()->count(),
                    'reja'          => round($g->sum('reja'), 2),
                    'bajarildi'     => round($kiritilgan->sum('bajarildi'), 2),
                    'foiz'          => $rejaK > 0 ? round($kiritilgan->sum('bajarildi') * 100 / $rejaK, 1) : null,
                    'bajarganlar'   => $kiritilgan->filter(fn ($r) => $r['bajarildi'] >= $r['reja'])->count(),
                    'bajarmaganlar' => $kiritilgan->filter(fn ($r) => $r['bajarildi'] < $r['reja'])->count(),
                    'kiritilmagan'  => $g->whereNull('bajarildi')->count(),
                    'qatorlar'      => $g->values()->all(),
                ];
            })
            ->sortBy(fn ($g) => [EkinTuri::top($g['korsatkich'], false)?->tartib ?? 9999, $g['korsatkich']])
            ->values()->all();

        return [
            'yil'           => $yil,
            'yillar'        => $yillar,
            'ekinlar'       => $ekinlar,
            'ekin'          => $ekin,
            'holat'         => $holat,
            'korsatkichlar' => $korsatkichlar,
            'guruhlar'      => $guruhlar,
            'fermerlar'     => $fermerlar->take(500)->all(),
        ];
    }

    /** Soliq qarzdorligi: qarzdor fermerlar (eng kattasidan) va tumanlar kesimida */
    public function qarzdorlik(): array
    {
        $q = fn () => Fermer::ruxsatli($this->u)
            ->when($this->tumanId, fn ($q) => $q->where('fermerlar.tuman_id', $this->tumanId))
            ->where('fermerlar.soliq_qarzi', '>', 0);

        $fermerlar = $q()->with('tuman:id,nomi')->orderByDesc('soliq_qarzi')->limit(500)
            ->get(['id', 'nomi', 'stir', 'rahbar', 'telefon', 'tuman_id', 'soliq_qarzi', 'soliq_qarzi_sana'])
            ->map(fn (Fermer $f) => [
                'fermer_id' => $f->id,
                'fermer'    => $f->nomi,
                'stir'      => $f->stir,
                'rahbar'    => $f->rahbar,
                'telefon'   => $f->telefon,
                'tuman'     => $f->tuman?->nomi,
                'qarz'      => (float) $f->soliq_qarzi,
                'sana'      => $f->soliq_qarzi_sana?->format('Y-m-d'),
            ])->values()->all();

        $tumanlar = $q()->join('tumanlar', 'tumanlar.id', '=', 'fermerlar.tuman_id')->toBase()
            ->selectRaw('tumanlar.nomi AS tuman, COUNT(*) AS soni, SUM(fermerlar.soliq_qarzi) AS qarz')
            ->groupBy('tumanlar.id', 'tumanlar.nomi')
            ->orderByDesc('qarz')
            ->get()
            ->map(fn ($r) => ['tuman' => $r->tuman, 'soni' => (int) $r->soni, 'qarz' => (float) $r->qarz])
            ->values()->all();

        return [
            'soni'     => count($fermerlar),
            'jami'     => round(array_sum(array_column($fermerlar, 'qarz')), 2),
            'tumanlar' => $tumanlar,
            'fermerlar'=> $fermerlar,
        ];
    }

    /** Hosil topshirish: ekinlar, punktlar, kunlar kesimida va punkt qarzlari qoldig'i */
    public function hosil(string $dan, string $gacha): array
    {
        $ids = $this->u->ruxsatliTumanIdlar();
        $asos = fn () => DB::table('hosil_topshirish as h')
            ->whereBetween('h.sana', [$dan, $gacha])
            ->when($ids !== null, fn ($q) => $q->whereIn('h.tuman_id', $ids))
            ->when($this->tumanId, fn ($q) => $q->where('h.tuman_id', $this->tumanId));

        $ustunlar = "COALESCE(SUM(h.miqdor), 0) AS miqdor,
                     COALESCE(SUM(CASE WHEN h.turi = 'pullik' THEN h.miqdor ELSE 0 END), 0) AS pullik,
                     COALESCE(SUM(CASE WHEN h.turi = 'qarz_uzish' THEN h.miqdor ELSE 0 END), 0) AS qarz_uzish,
                     COALESCE(SUM(h.summa), 0) AS summa,
                     COUNT(DISTINCT h.fermer_id) AS fermerlar";
        $sonlar = fn ($qator) => $this->sonlar($qator, ['fermerlar'], ['miqdor', 'pullik', 'qarz_uzish', 'summa']);

        $ekinlar = $sonlar($asos()->selectRaw("h.ekin, $ustunlar")->groupBy('h.ekin')->orderByDesc('miqdor')->get());
        $punktlar = $sonlar($asos()->join('qabul_punktlari as p', 'p.id', '=', 'h.punkt_id')
            ->selectRaw("p.nomi AS punkt, $ustunlar")->groupBy('p.id', 'p.nomi')->orderByDesc('miqdor')->get());
        $kunlar = $sonlar($asos()->selectRaw("h.sana, $ustunlar")->groupBy('h.sana')->orderByDesc('h.sana')->limit(120)->get());
        $sinflar = $sonlar($asos()->selectRaw("h.ekin, h.sinf, $ustunlar")->groupBy('h.ekin', 'h.sinf')->orderBy('h.ekin')->orderBy('h.sinf')->get());

        // Punkt qarzlari: jami berilgan, qarz uzish uchun topshirilgan hosil summasi va qoldiq (sana oralig'idan qat'i nazar)
        $qarzSorov = DB::table('punkt_qarzlari as q')
            ->when($ids !== null, fn ($q) => $q->whereIn('q.tuman_id', $ids))
            ->when($this->tumanId, fn ($q) => $q->where('q.tuman_id', $this->tumanId));
        $uzishSorov = DB::table('hosil_topshirish as h')->where('h.turi', 'qarz_uzish')
            ->when($ids !== null, fn ($q) => $q->whereIn('h.tuman_id', $ids))
            ->when($this->tumanId, fn ($q) => $q->where('h.tuman_id', $this->tumanId));
        $berilgan = (float) (clone $qarzSorov)->sum('q.summa');
        $uzildi = (float) (clone $uzishSorov)->sum('h.summa');
        // Hosil hisobida (tonnada) berilgan qarz va uning hosil bilan uzilishi
        $berilganT = (float) (clone $qarzSorov)->sum('q.miqdor');
        $uzildiT = (float) (clone $uzishSorov)->whereExists(fn ($q) => $q->from('punkt_qarzlari as pq')
            ->whereColumn('pq.fermer_id', 'h.fermer_id')->whereColumn('pq.punkt_id', 'h.punkt_id')->where('pq.miqdor', '>', 0))
            ->sum('h.miqdor');

        return [
            'dan'      => $dan,
            'gacha'    => $gacha,
            'jami'     => [
                'miqdor'     => round(array_sum(array_column($ekinlar, 'miqdor')), 3),
                'pullik'     => round(array_sum(array_column($ekinlar, 'pullik')), 3),
                'qarz_uzish' => round(array_sum(array_column($ekinlar, 'qarz_uzish')), 3),
                'summa'      => round(array_sum(array_column($ekinlar, 'summa')), 2),
            ],
            'ekinlar'  => $ekinlar,
            'punktlar' => $punktlar,
            'kunlar'   => $kunlar,
            'sinflar'  => $sinflar,
            'punkt_qarzi' => [
                'berilgan'   => round($berilgan, 2), 'uzildi' => round($uzildi, 2), 'qoldiq' => round($berilgan - $uzildi, 2),
                'berilgan_t' => round($berilganT, 3), 'uzildi_t' => round($uzildiT, 3),
                'qoldiq_t'   => $berilganT > 0 ? round($berilganT - $uzildiT, 3) : 0,
            ],
        ];
    }

    // ---------- yordamchilar ----------

    private function rejaSorovi(): QueryBuilder
    {
        $ids = $this->u->ruxsatliTumanIdlar();

        return FermerReja::query()->toBase()
            ->join('fermerlar', 'fermerlar.id', '=', 'fermer_rejalar.fermer_id')
            ->when($ids !== null, fn ($q) => $q->whereIn('fermerlar.tuman_id', $ids))
            ->when($this->tumanId, fn ($q) => $q->where('fermerlar.tuman_id', $this->tumanId));
    }

    /** DB natijasini massivga: butun va kasr sonlarni to'g'ri turga keltirish */
    private function sonlar($qatorlar, array $butun, array $kasr): array
    {
        return $qatorlar->map(function ($r) use ($butun, $kasr) {
            $r = (array) $r;
            foreach ($butun as $k) {
                $r[$k] = (int) $r[$k];
            }
            foreach ($kasr as $k) {
                $r[$k] = round((float) $r[$k], 2);
            }

            return $r;
        })->values()->all();
    }
}
