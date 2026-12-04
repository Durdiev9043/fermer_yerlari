<?php

namespace App\Http\Controllers;

use App\Models\EkinTuri;
use App\Models\Fermer;
use App\Models\FermerReja;
use App\Models\HosilTopshirish;
use App\Models\PunktQarzi;
use App\Models\QabulPunkti;
use App\Support\HosilXizmati;
use App\Support\SinfQatorlari;
use App\Support\Jurnal;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Kunlik hosil topshirish va fermerlarning punktlardan qarzi */
class HosilController extends Controller
{
    /** Ro'yxat: sayt sahifasi yoki JSON (mobil ilova) */
    public function index(Request $r)
    {
        $dan = $r->filled('dan') ? Carbon::parse($r->input('dan'))->startOfDay() : today();
        $gacha = $r->filled('gacha') ? Carbon::parse($r->input('gacha'))->startOfDay() : today();

        $q = HosilTopshirish::ruxsatli()
            ->whereBetween('sana', [$dan->format('Y-m-d'), $gacha->format('Y-m-d')])
            ->when($r->filled('tuman_id'), fn ($q) => $q->where('hosil_topshirish.tuman_id', $r->integer('tuman_id')))
            ->when($r->filled('fermer_id'), fn ($q) => $q->where('fermer_id', $r->integer('fermer_id')))
            ->when($r->filled('punkt_id'), fn ($q) => $q->where('punkt_id', $r->integer('punkt_id')))
            ->when($r->user()->punktCheklovi() !== null, fn ($q) => $q->where('punkt_id', $r->user()->punktCheklovi()))
            ->when($r->filled('ekin'), fn ($q) => $q->where('ekin', $r->input('ekin')))
            ->when($r->filled('turi'), fn ($q) => $q->where('turi', $r->input('turi')));

        $jami = (clone $q)->toBase()->selectRaw("
            COUNT(*) AS soni,
            COALESCE(SUM(miqdor), 0) AS miqdor,
            COALESCE(SUM(CASE WHEN turi = 'pullik' THEN miqdor ELSE 0 END), 0) AS pullik,
            COALESCE(SUM(CASE WHEN turi = 'qarz_uzish' THEN miqdor ELSE 0 END), 0) AS qarz_uzish,
            COALESCE(SUM(summa), 0) AS summa")->first();

        // Kunlar va ekinlar kesimida
        $kunlik = (clone $q)->toBase()->selectRaw("
                sana, ekin,
                SUM(miqdor) AS miqdor,
                SUM(CASE WHEN turi = 'pullik' THEN miqdor ELSE 0 END) AS pullik,
                SUM(CASE WHEN turi = 'qarz_uzish' THEN miqdor ELSE 0 END) AS qarz_uzish,
                COUNT(DISTINCT fermer_id) AS fermerlar")
            ->groupBy('sana', 'ekin')->orderByDesc('sana')->orderBy('ekin')->get();

        // Ekin va sinflar kesimida
        $sinflar = (clone $q)->toBase()->selectRaw("
                ekin, sinf,
                SUM(miqdor) AS miqdor,
                SUM(CASE WHEN turi = 'pullik' THEN miqdor ELSE 0 END) AS pullik,
                SUM(CASE WHEN turi = 'qarz_uzish' THEN miqdor ELSE 0 END) AS qarz_uzish,
                COALESCE(SUM(summa), 0) AS summa")
            ->groupBy('ekin', 'sinf')->orderBy('ekin')->orderBy('sinf')->get();

        $royxat = $q->with(['fermer:id,nomi,stir', 'punkt:id,nomi', 'user:id,name'])
            ->orderByDesc('sana')->orderByDesc('id');

        if ($r->expectsJson()) {
            return response()->json([
                'dan'    => $dan->format('Y-m-d'),
                'gacha'  => $gacha->format('Y-m-d'),
                'jami'   => $jami,
                'kunlik' => $kunlik,
                'sinflar' => $sinflar,
                'royxat' => $royxat->limit(300)->get()->map(fn ($h) => $h->toApi() + ['fermer' => $h->fermer?->nomi, 'fermer_id' => $h->fermer_id]),
            ]);
        }

        return view('hosil.index', [
            'royxat'    => $royxat->paginate(100)->withQueryString(),
            'jami'      => $jami,
            'kunlik'    => $kunlik,
            'sinflar'   => $sinflar,
            'dan'       => $dan,
            'gacha'     => $gacha,
            'tumanlar'  => $this->tumanlar(),
            'punktlar'  => QabulPunkti::ruxsatli()
                ->when($r->user()->punktCheklovi() !== null, fn ($q) => $q->whereKey($r->user()->punktCheklovi()))
                ->orderBy('nomi')->get(['id', 'nomi', 'tuman_id']),
            'fermerlar' => Fermer::ruxsatli()->orderBy('nomi')->get(['id', 'nomi', 'stir', 'tuman_id']),
            'ekinlar'   => EkinTuri::royxat(),
        ]);
    }

    /** Hosil topshirildi (fermer kartochkasi, Hosil sahifasi yoki mobil ilovadan) */
    /**
     * Hosil topshirildi. Bir yozuvda bir nechta sinf qatori bo'lishi mumkin (har biri alohida yozuv):
     * qatorlar[i][sinf, miqdor (tonna), narx (so'm/t), summa]. Narx bo'sh bo'lsa — sinfning tavsiya narxi,
     * qarz uzishda esa qarz berilgandagi narx olinadi.
     */
    public function store(Request $r, Fermer $fermer)
    {
        $this->tumanTekshir($fermer->tuman_id);
        $this->ozPunkti($r);

        $d = $r->validate([
            'punkt_id'     => ['required', 'integer', Rule::exists('qabul_punktlari', 'id')->where('tuman_id', $fermer->tuman_id)],
            'sana'         => 'required|date|before_or_equal:today',
            'ekin_turi_id' => 'nullable|integer',
            'ekin'         => 'nullable|string|max:100',
            'turi'         => 'required|in:pullik,qarz_uzish',
            'izoh'         => 'nullable|string|max:255',
            'qatorlar'     => 'nullable|array|max:20',
        ], [
            'punkt_id.exists'      => 'Punkt fermer tumaniga tegishli emas.',
            'sana.before_or_equal' => 'Kelajakdagi sana kiritib bo\'lmaydi.',
        ], ['punkt_id' => 'Punkt', 'turi' => 'Turi']);

        $tur = EkinTuri::top($d['ekin_turi_id'] ?? $d['ekin'] ?? null);
        if (! $tur) {
            throw ValidationException::withMessages(['ekin_turi_id' => "Ekinni ro'yxatdan tanlang."]);
        }

        $qatorlar = SinfQatorlari::oqi($r);
        if (! $qatorlar) {
            throw ValidationException::withMessages(['qatorlar' => 'Kamida bitta qatorda miqdorni (tonna) kiriting.']);
        }

        $qarz = null;
        if ($d['turi'] === 'qarz_uzish') {
            $qarz = HosilXizmati::punktQarzlari($fermer->id, (int) $d['punkt_id'])[0] ?? null;
            if (! $qarz || ($qarz['qoldiq'] <= 0 && $qarz['qoldiq_t'] <= 0)) {
                throw ValidationException::withMessages(['turi' => "Fermerning bu punktdan qarzi yo'q. Turini \"Pullik\" qiling yoki avval qarzni kiriting."]);
            }
        }

        foreach ($qatorlar as $i => &$q) {
            if (! $q['miqdor'] || $q['miqdor'] > 100000) {
                throw ValidationException::withMessages(['qatorlar' => ($i + 1) . '-qator: miqdor (tonna) 0 dan katta bo\'lsin.']);
            }
            SinfQatorlari::sinfniTekshir($tur, $q, $i);
            if ($q['narx'] === null && $qarz) {
                $q['narx'] = HosilXizmati::qarzNarxi($fermer->id, (int) $d['punkt_id'], $tur->id, $q['sinf']);
            }
            $q['summa'] ??= $q['narx'] !== null ? round($q['miqdor'] * $q['narx'], 2) : null;

            // Qarz faqat pulda yozilgan bo'lsa — uzish summasi kerak
            if ($qarz && $qarz['qarz_t'] <= 0 && ! $q['summa']) {
                throw ValidationException::withMessages(['qatorlar' => ($i + 1) . "-qator: qarz pulda yozilgan — narx yoki summani kiriting."]);
            }
        }
        unset($q);

        $yozuvlar = DB::transaction(function () use ($d, $fermer, $tur, $qatorlar) {
            $yozuvlar = [];
            foreach ($qatorlar as $q) {
                $yozuvlar[] = HosilTopshirish::create([
                    'fermer_id'    => $fermer->id,
                    'tuman_id'     => $fermer->tuman_id,
                    'punkt_id'     => $d['punkt_id'],
                    'sana'         => $d['sana'],
                    'ekin_turi_id' => $tur->id,
                    'ekin'         => $tur->nomi,
                    'sinf'         => $q['sinf'],
                    'miqdor'       => $q['miqdor'],
                    'narx'         => $q['narx'],
                    'summa'        => $q['summa'],
                    'turi'         => $d['turi'],
                    'izoh'         => $d['izoh'] ?? null,
                    'user_id'      => auth()->id(),
                ]);
            }
            HosilXizmati::rejaniYangila($fermer->id, (int) date('Y', strtotime($d['sana'])), $tur->nomi);

            return $yozuvlar;
        });
        foreach ($yozuvlar as $h) {
            Jurnal::yoz('yaratildi', $h, ['fermer' => $fermer->nomi, 'punkt' => $h->punkt?->nomi, 'summa' => $h->summa]);
        }

        if ($r->expectsJson()) {
            return response()->json(collect($yozuvlar)->map(fn ($h) => $h->load('punkt:id,nomi')->toApi()), 201);
        }

        $jami = rtrim(rtrim(number_format(array_sum(array_column($qatorlar, 'miqdor')), 3, ',', ' '), '0'), ',');

        return back()->with('xabar', "Hosil yozildi: {$tur->nomi}, {$jami} t" . (count($yozuvlar) > 1 ? ' (' . count($yozuvlar) . ' sinf)' : '')
            . ' — ' . HosilTopshirish::TURLAR[$d['turi']]);
    }

    public function destroy(HosilTopshirish $hosil)
    {
        $this->tumanTekshir($hosil->tuman_id);
        $this->punktTekshir($hosil->punkt_id);

        DB::transaction(function () use ($hosil) {
            Jurnal::yoz('ochirildi', $hosil, ['sana' => $hosil->sana->format('Y-m-d'), 'summa' => $hosil->summa]);
            $hosil->delete();
            HosilXizmati::rejaniYangila($hosil->fermer_id, (int) $hosil->sana->year, $hosil->ekin);
        });

        return back()->with('xabar', "Hosil yozuvi o'chirildi");
    }

    // ---------- Punkt qarzlari ----------

    /**
     * Punkt qarz berdi. Ikki xil:
     *  - faqat pulda: summa;
     *  - hosil hisobida: ekin + sinf qatorlari (tonna, narx, summa — ikkitasi kifoya, uchinchisi hisoblanadi).
     */
    public function qarzStore(Request $r, Fermer $fermer)
    {
        $this->tumanTekshir($fermer->tuman_id);
        $this->ozPunkti($r);

        $d = $r->validate([
            'punkt_id'     => ['required', 'integer', Rule::exists('qabul_punktlari', 'id')->where('tuman_id', $fermer->tuman_id)],
            'sana'         => 'required|date',
            'ekin_turi_id' => 'nullable|integer',
            'ekin'         => 'nullable|string|max:100',
            'izoh'         => 'nullable|string|max:255',
            'qatorlar'     => 'nullable|array|max:20',
        ], ['punkt_id.exists' => 'Punkt fermer tumaniga tegishli emas.'], ['punkt_id' => 'Punkt']);

        $tanlangan = $d['ekin_turi_id'] ?? $d['ekin'] ?? null;
        $tur = EkinTuri::top($tanlangan);
        if ($tanlangan && ! $tur) {
            throw ValidationException::withMessages(['ekin_turi_id' => "Ekinni ro'yxatdan tanlang."]);
        }

        $qatorlar = SinfQatorlari::oqi($r);
        if (! $qatorlar) {
            throw ValidationException::withMessages(['qatorlar' => $tur ? 'Kamida bitta qatorda tonna va narxni (yoki summani) kiriting.' : 'Summani kiriting.']);
        }

        foreach ($qatorlar as $i => &$q) {
            if (! $tur) {                       // faqat pulda
                if (! $q['summa']) {
                    throw ValidationException::withMessages(['qatorlar' => 'Summani kiriting yoki ekinni tanlab, hosil hisobida yozing.']);
                }
                $q = ['sinf' => null, 'miqdor' => null, 'narx' => null, 'summa' => $q['summa']];
                continue;
            }
            SinfQatorlari::sinfniTekshir($tur, $q, $i);
            [$m, $n, $sm] = [$q['miqdor'], $q['narx'], $q['summa']];
            if ($sm === null && $m && $n) {
                $sm = round($m * $n, 2);
            } elseif ($m === null && $sm && $n) {
                $m = round($sm / $n, 3);
            } elseif ($n === null && $m && $sm) {
                $n = round($sm / $m, 2);
            }
            if (! $m || ! $sm) {
                throw ValidationException::withMessages(['qatorlar' => ($i + 1) . "-qator: tonna va narxni (yoki summani) kiriting — qarz hosilga hisoblanadi."]);
            }
            $q = ['sinf' => $q['sinf'], 'miqdor' => $m, 'narx' => $n, 'summa' => $sm];
        }
        unset($q);

        $yozuvlar = DB::transaction(fn () => array_map(fn ($q) => PunktQarzi::create($q + [
            'fermer_id'    => $fermer->id,
            'tuman_id'     => $fermer->tuman_id,
            'punkt_id'     => $d['punkt_id'],
            'sana'         => $d['sana'],
            'ekin_turi_id' => $tur?->id,
            'ekin'         => $tur?->nomi,
            'izoh'         => $d['izoh'] ?? null,
            'user_id'      => auth()->id(),
        ]), $qatorlar));
        foreach ($yozuvlar as $q) {
            Jurnal::yoz('yaratildi', $q, ['fermer' => $fermer->nomi, 'punkt' => $q->punkt?->nomi]);
        }

        if ($r->expectsJson()) {
            return response()->json(collect($yozuvlar)->map->toApi(), 201);
        }

        $summa = number_format(array_sum(array_column($qatorlar, 'summa')), 0, '.', ' ');
        $t = array_sum(array_column($qatorlar, 'miqdor'));

        return back()->with('xabar', "Punkt qarzi yozildi: {$summa} so'm" . ($t ? " = {$tur->nomi} " . rtrim(rtrim(number_format($t, 3, ',', ' '), '0'), ',') . ' t' : ''));
    }

    public function qarzDestroy(PunktQarzi $qarz)
    {
        $this->tumanTekshir($qarz->tuman_id);
        $this->punktTekshir($qarz->punkt_id);
        Jurnal::yoz('ochirildi', $qarz);
        $qarz->delete();

        return back()->with('xabar', "Qarz yozuvi o'chirildi");
    }

    // ---------- Punkt xodimi cheklovi ----------

    /** Punkt xodimi yozsa — punkt har doim o'zining punkti */
    private function ozPunkti(Request $r): void
    {
        $p = $r->user()->punktCheklovi();
        if ($p !== null) {
            abort_if($p === 0, 403, "Sizga qabul punkti biriktirilmagan. Tuman rahbariga murojaat qiling.");
            $r->merge(['punkt_id' => $p]);
        }
    }

    private function punktTekshir(?int $punktId): void
    {
        $p = auth()->user()->punktCheklovi();
        abort_if($p !== null && $p !== (int) $punktId, 403, "Faqat o'z punktingiz yozuvlarini o'chira olasiz.");
    }
}
