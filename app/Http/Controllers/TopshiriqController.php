<?php

namespace App\Http\Controllers;

use App\Models\Fermer;
use App\Models\Topshiriq;
use App\Models\YerMaydoni;
use App\Support\Jurnal;
use Illuminate\Http\Request;

/**
 * Fermerlarga og'zaki berilgan topshiriqlar (eslatmalar).
 * Sayt va mobil ilova uchun umumiy: JSON so'ralsa JSON qaytaradi.
 */
class TopshiriqController extends Controller
{
    /** Ro'yxat: sayt sahifasi yoki /api/v1/topshiriqlar */
    public function index(Request $r)
    {
        $holat = $r->input('holat', 'faol');

        $q = Topshiriq::ruxsatli()->with(['fermer:id,nomi,stir,rahbar,telefon,tuman_id', 'fermer.tuman:id,nomi', 'user:id,name'])
            ->when($r->filled('tuman_id'), fn ($q) => $q->where('topshiriqlar.tuman_id', $r->integer('tuman_id')))
            ->when($r->filled('fermer_id'), fn ($q) => $q->where('fermer_id', $r->integer('fermer_id')))
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('matn', 'like', '%' . $r->q . '%')
                ->orWhere('beruvchi', 'like', '%' . $r->q . '%')));

        match ($holat) {
            'faol'          => $q->faol(),
            'muddati_otgan' => $q->faol()->whereDate('muddat', '<', today()),
            'bajarilgan'    => $q->where('bajarildi', true),
            default         => null,
        };
        $q->muhimlikBoyicha();

        if ($r->expectsJson()) {
            $royxat = $q->limit(500)->get();
            // Har bir fermerning xaritadagi konturlari — ilovada topshiriqdan konturga o'tish uchun
            $konturlar = YerMaydoni::whereIn('fermer_id', $royxat->pluck('fermer_id')->unique())
                ->whereNotNull('chegara')->get(['id', 'fermer_id', 'kontur_raqami'])->groupBy('fermer_id');

            return response()->json($royxat->map(fn (Topshiriq $t) => $t->toApi() + [
                'fermer'    => $t->fermer ? [
                    'id' => $t->fermer->id, 'nomi' => $t->fermer->nomi, 'stir' => $t->fermer->stir,
                    'rahbar' => $t->fermer->rahbar, 'telefon' => $t->fermer->telefon,
                    'tuman' => $t->fermer->tuman?->nomi,
                ] : null,
                'konturlar' => ($konturlar[$t->fermer_id] ?? collect())
                    ->map(fn ($m) => ['id' => $m->id, 'kontur_raqami' => $m->kontur_raqami])->values(),
            ]));
        }

        return view('topshiriqlar.index', [
            'topshiriqlar' => $q->paginate(50)->withQueryString(),
            'holat'        => $holat,
            'tumanlar'     => $this->tumanlar(),
            'fermerlar'    => Fermer::ruxsatli()->orderBy('nomi')->get(['id', 'nomi']),
        ]);
    }

    public function store(Request $r, Fermer $fermer)
    {
        $this->tumanTekshir($fermer->tuman_id);

        $d = $r->validate([
            'matn'          => 'required|string|max:2000',
            'beruvchi'      => 'nullable|string|max:255',
            'berilgan_sana' => 'nullable|date',
            'muddat'        => 'nullable|date',
        ], [], ['matn' => 'Topshiriq matni', 'beruvchi' => 'Kim bergan', 'muddat' => 'Muddat']);

        $t = Topshiriq::create($d + [
            'fermer_id'     => $fermer->id,
            'tuman_id'      => $fermer->tuman_id,
            'berilgan_sana' => $d['berilgan_sana'] ?? today(),
            'user_id'       => auth()->id(),
        ]);
        Jurnal::yoz('yaratildi', $t, ['fermer' => $fermer->nomi, 'muddat' => $t->muddat?->format('Y-m-d')]);

        if ($r->expectsJson()) {
            return response()->json($t->load('user:id,name')->toApi(), 201);
        }

        return back()->with('xabar', "Topshiriq qo'shildi");
    }

    /** Bajarildi deb belgilash yoki qayta ochish */
    public function holat(Request $r, Topshiriq $topshiriq)
    {
        $this->tumanTekshir($topshiriq->tuman_id);

        $d = $r->validate([
            'bajarildi' => 'required|boolean',
            'natija'    => 'nullable|string|max:2000',
        ]);

        $bajarildi = filter_var($d['bajarildi'], FILTER_VALIDATE_BOOLEAN);
        $topshiriq->update([
            'bajarildi'       => $bajarildi,
            'bajarilgan_sana' => $bajarildi ? today() : null,
            'natija'          => $bajarildi ? ($d['natija'] ?? $topshiriq->natija) : $topshiriq->natija,
        ]);
        Jurnal::yoz($bajarildi ? 'bajarildi' : 'qayta_ochildi', $topshiriq, array_filter(['natija' => $d['natija'] ?? null]));

        if ($r->expectsJson()) {
            return response()->json($topshiriq->load('user:id,name')->toApi());
        }

        return back()->with('xabar', $bajarildi ? 'Topshiriq bajarildi deb belgilandi' : 'Topshiriq qayta ochildi');
    }

    public function destroy(Topshiriq $topshiriq)
    {
        $this->tumanTekshir($topshiriq->tuman_id);

        Jurnal::yoz('ochirildi', $topshiriq, ['matn' => $topshiriq->matn]);
        $topshiriq->delete();

        return back()->with('xabar', "Topshiriq o'chirildi");
    }
}
