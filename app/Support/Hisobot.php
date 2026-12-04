<?php

namespace App\Support;

use App\Models\Fermer;
use App\Models\FermerReja;
use App\Models\User;
use App\Models\YerMaydoni;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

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
    public function hammasi(?int $yil = null): array
    {
        return [
            'ekinlar'    => $this->ekinlar($yil),
            'toifalar'   => $this->toifalar(),
            'rejalar'    => $this->rejalar($yil),
            'qarzdorlik' => $this->qarzdorlik(),
        ];
    }

    /** Ekin turlari bo'yicha: konturlar, fermerlar, maydon */
    public function ekinlar(?int $yil = null): array
    {
        $yil ??= (int) now()->year;

        // Shu yil ekin yozilgan konturlar: ekin bo'yicha
        $ekilgan = DB::table('kontur_ekinlari as ke')
            ->join('yer_maydonlari as ym', 'ym.id', '=', 'ke.yer_maydoni_id')
            ->where('ke.yil', $yil)
            ->when($this->u->ruxsatliTumanIdlar() !== null, fn ($q) => $q->whereIn('ke.tuman_id', $this->u->ruxsatliTumanIdlar()))
            ->when($this->tumanId, fn ($q) => $q->where('ke.tuman_id', $this->tumanId))
            ->selectRaw("ke.ekin,
                         COUNT(DISTINCT ke.yer_maydoni_id) AS konturlar,
                         COUNT(DISTINCT ke.fermer_id) AS fermerlar,
                         COALESCE(SUM(COALESCE(ke.maydon_ga, ym.maydon_ga)), 0) AS xarita_ga,
                         COALESCE(SUM(COALESCE(ke.maydon_ga, ym.hujjat_maydon_ga)), 0) AS hujjat_ga")
            ->groupBy('ke.ekin')
            ->orderByDesc('xarita_ga')
            ->get();

        // Ekin yozilmagan konturlar
        $belgisiz = YerMaydoni::ruxsatli($this->u)
            ->when($this->tumanId, fn ($q) => $q->where('yer_maydonlari.tuman_id', $this->tumanId))
            ->whereNotExists(fn ($q) => $q->from('kontur_ekinlari as ke')->whereColumn('ke.yer_maydoni_id', 'yer_maydonlari.id')->where('ke.yil', $yil))
            ->toBase()
            ->selectRaw("'Belgilanmagan' AS ekin, COUNT(*) AS konturlar, COUNT(DISTINCT fermer_id) AS fermerlar,
                         COALESCE(SUM(maydon_ga), 0) AS xarita_ga, COALESCE(SUM(hujjat_maydon_ga), 0) AS hujjat_ga")
            ->first();

        $hammasi = $ekilgan;
        if ($belgisiz && (int) $belgisiz->konturlar > 0) {
            $hammasi = $hammasi->push($belgisiz);
        }
        $qatorlar = $this->sonlar($hammasi, ['konturlar', 'fermerlar'], ['xarita_ga', 'hujjat_ga']);

        return [
            'yil'      => $yil,
            'qatorlar' => $qatorlar,
            'jami'     => [
                'konturlar' => array_sum(array_column($qatorlar, 'konturlar')),
                'xarita_ga' => round(array_sum(array_column($qatorlar, 'xarita_ga')), 2),
                'hujjat_ga' => round(array_sum(array_column($qatorlar, 'hujjat_ga')), 2),
            ],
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
    public function rejalar(?int $yil = null): array
    {
        $asos = fn () => $this->rejaSorovi();

        $yillar = $asos()->distinct()->orderByDesc('fermer_rejalar.yil')->pluck('fermer_rejalar.yil')
            ->map(fn ($y) => (int) $y)->values()->all();
        $yil ??= $yillar[0] ?? (int) now()->year;

        $korsatkichlar = $asos()->where('fermer_rejalar.yil', $yil)
            ->selectRaw("fermer_rejalar.korsatkich, fermer_rejalar.birlik,
                         COUNT(DISTINCT fermer_rejalar.fermer_id) AS fermerlar,
                         COALESCE(SUM(fermer_rejalar.reja), 0) AS reja,
                         COALESCE(SUM(fermer_rejalar.bajarildi), 0) AS bajarildi,
                         COALESCE(SUM(CASE WHEN fermer_rejalar.bajarildi IS NOT NULL THEN fermer_rejalar.reja END), 0) AS reja_kiritilgan,
                         SUM(CASE WHEN fermer_rejalar.bajarildi IS NOT NULL AND fermer_rejalar.bajarildi < fermer_rejalar.reja THEN 1 ELSE 0 END) AS bajarmaganlar")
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
                'bajarmaganlar' => (int) $r->bajarmaganlar,
            ])->values()->all();

        $fermerlar = $asos()->where('fermer_rejalar.yil', $yil)
            ->leftJoin('tumanlar', 'tumanlar.id', '=', 'fermerlar.tuman_id')
            ->select('fermerlar.id AS fermer_id', 'fermerlar.nomi AS fermer', 'tumanlar.nomi AS tuman',
                     'fermer_rejalar.korsatkich', 'fermer_rejalar.birlik', 'fermer_rejalar.reja', 'fermer_rejalar.bajarildi')
            ->selectRaw('CASE WHEN fermer_rejalar.bajarildi IS NULL OR fermer_rejalar.reja = 0 THEN NULL
                              ELSE ROUND(fermer_rejalar.bajarildi * 100 / fermer_rejalar.reja, 1) END AS foiz')
            ->orderByRaw('foiz IS NULL, foiz')
            ->limit(500)
            ->get()
            ->map(fn ($r) => [
                'fermer_id'  => (int) $r->fermer_id,
                'fermer'     => $r->fermer,
                'tuman'      => $r->tuman,
                'korsatkich' => $r->korsatkich,
                'birlik'     => $r->birlik,
                'reja'       => (float) $r->reja,
                'bajarildi'  => $r->bajarildi === null ? null : (float) $r->bajarildi,
                'foiz'       => $r->foiz === null ? null : (float) $r->foiz,
            ])->values()->all();

        return ['yil' => $yil, 'yillar' => $yillar, 'korsatkichlar' => $korsatkichlar, 'fermerlar' => $fermerlar];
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

        // Punkt qarzlari: jami berilgan, qarz uzish uchun topshirilgan hosil summasi va qoldiq (sana oralig'idan qat'i nazar)
        $qarzSorov = DB::table('punkt_qarzlari as q')
            ->when($ids !== null, fn ($q) => $q->whereIn('q.tuman_id', $ids))
            ->when($this->tumanId, fn ($q) => $q->where('q.tuman_id', $this->tumanId));
        $uzishSorov = DB::table('hosil_topshirish as h')->where('h.turi', 'qarz_uzish')
            ->when($ids !== null, fn ($q) => $q->whereIn('h.tuman_id', $ids))
            ->when($this->tumanId, fn ($q) => $q->where('h.tuman_id', $this->tumanId));
        $berilgan = (float) $qarzSorov->sum('q.summa');
        $uzildi = (float) $uzishSorov->sum('h.summa');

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
            'punkt_qarzi' => ['berilgan' => round($berilgan, 2), 'uzildi' => round($uzildi, 2), 'qoldiq' => round($berilgan - $uzildi, 2)],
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
