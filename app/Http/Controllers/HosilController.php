<?php

namespace App\Http\Controllers;

use App\Models\Fermer;
use App\Models\FermerReja;
use App\Models\HosilTopshirish;
use App\Models\PunktQarzi;
use App\Models\QabulPunkti;
use App\Support\HosilXizmati;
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

        $royxat = $q->with(['fermer:id,nomi,stir', 'punkt:id,nomi', 'user:id,name'])
            ->orderByDesc('sana')->orderByDesc('id');

        if ($r->expectsJson()) {
            return response()->json([
                'dan'    => $dan->format('Y-m-d'),
                'gacha'  => $gacha->format('Y-m-d'),
                'jami'   => $jami,
                'kunlik' => $kunlik,
                'royxat' => $royxat->limit(300)->get()->map(fn ($h) => $h->toApi() + ['fermer' => $h->fermer?->nomi, 'fermer_id' => $h->fermer_id]),
            ]);
        }

        return view('hosil.index', [
            'royxat'    => $royxat->paginate(100)->withQueryString(),
            'jami'      => $jami,
            'kunlik'    => $kunlik,
            'dan'       => $dan,
            'gacha'     => $gacha,
            'tumanlar'  => $this->tumanlar(),
            'punktlar'  => QabulPunkti::ruxsatli()
                ->when($r->user()->punktCheklovi() !== null, fn ($q) => $q->whereKey($r->user()->punktCheklovi()))
                ->orderBy('nomi')->get(['id', 'nomi', 'tuman_id']),
            'fermerlar' => Fermer::ruxsatli()->orderBy('nomi')->get(['id', 'nomi', 'stir', 'tuman_id']),
            'ekinlar'   => FermerReja::KORSATKICHLAR,
        ]);
    }

    /** Hosil topshirildi (fermer kartochkasi, Hosil sahifasi yoki mobil ilovadan) */
    public function store(Request $r, Fermer $fermer)
    {
        $this->tumanTekshir($fermer->tuman_id);
        $this->ozPunkti($r);
        foreach (['miqdor', 'narx', 'summa'] as $k) {
            if ($r->filled($k)) {
                $r->merge([$k => str_replace([' ', ','], ['', '.'], (string) $r->input($k))]);
            }
        }

        $d = $r->validate([
            'punkt_id' => ['required', 'integer', Rule::exists('qabul_punktlari', 'id')->where('tuman_id', $fermer->tuman_id)],
            'sana'     => 'required|date|before_or_equal:today',
            'ekin'     => 'required|string|max:100',
            'miqdor'   => 'required|numeric|gt:0|max:100000',
            'narx'     => 'nullable|numeric|min:0',
            'summa'    => 'nullable|numeric|min:0',
            'turi'     => 'required|in:pullik,qarz_uzish',
            'izoh'     => 'nullable|string|max:255',
        ], [
            'punkt_id.exists'      => 'Punkt fermer tumaniga tegishli emas.',
            'sana.before_or_equal' => 'Kelajakdagi sana kiritib bo\'lmaydi.',
        ], ['punkt_id' => 'Punkt', 'ekin' => 'Ekin', 'miqdor' => 'Miqdor', 'turi' => 'Turi']);

        $d['ekin'] = trim($d['ekin']);
        $d['summa'] ??= isset($d['narx']) ? round($d['miqdor'] * $d['narx'], 2) : null;

        if ($d['turi'] === 'qarz_uzish') {
            if (! $d['summa']) {
                throw ValidationException::withMessages(['summa' => "Qarz uzish uchun narx yoki summani kiriting — qarz shu summaga kamayadi."]);
            }
            $qoldiq = HosilXizmati::punktQarzlari($fermer->id, (int) $d['punkt_id'])[0]['qoldiq'] ?? 0;
            if ($qoldiq <= 0) {
                throw ValidationException::withMessages(['turi' => "Fermerning bu punktdan qarzi yo'q. Turini \"Pullik\" qiling yoki avval qarzni kiriting."]);
            }
        }

        $h = DB::transaction(function () use ($d, $fermer) {
            $h = HosilTopshirish::create($d + [
                'fermer_id' => $fermer->id,
                'tuman_id'  => $fermer->tuman_id,
                'user_id'   => auth()->id(),
            ]);
            HosilXizmati::rejaniYangila($fermer->id, (int) $h->sana->year, $h->ekin);

            return $h;
        });
        Jurnal::yoz('yaratildi', $h, ['fermer' => $fermer->nomi, 'punkt' => $h->punkt?->nomi, 'summa' => $h->summa]);

        if ($r->expectsJson()) {
            return response()->json($h->load('punkt:id,nomi')->toApi(), 201);
        }

        return back()->with('xabar', "Hosil yozildi: {$h->ekin}, {$h->miqdor} t ({$h->turiNomi()})");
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

    public function qarzStore(Request $r, Fermer $fermer)
    {
        $this->tumanTekshir($fermer->tuman_id);
        $this->ozPunkti($r);
        if ($r->filled('summa')) {
            $r->merge(['summa' => str_replace([' ', ','], ['', '.'], (string) $r->input('summa'))]);
        }

        $d = $r->validate([
            'punkt_id' => ['required', 'integer', Rule::exists('qabul_punktlari', 'id')->where('tuman_id', $fermer->tuman_id)],
            'sana'     => 'required|date',
            'summa'    => 'required|numeric|gt:0',
            'izoh'     => 'nullable|string|max:255',
        ], ['punkt_id.exists' => 'Punkt fermer tumaniga tegishli emas.'], ['punkt_id' => 'Punkt', 'summa' => 'Summa']);

        $q = PunktQarzi::create($d + ['fermer_id' => $fermer->id, 'tuman_id' => $fermer->tuman_id, 'user_id' => auth()->id()]);
        Jurnal::yoz('yaratildi', $q, ['fermer' => $fermer->nomi, 'punkt' => $q->punkt?->nomi]);

        if ($r->expectsJson()) {
            return response()->json(['ok' => true], 201);
        }

        return back()->with('xabar', "Punkt qarzi yozildi");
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
