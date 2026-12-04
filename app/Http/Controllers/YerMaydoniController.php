<?php

namespace App\Http\Controllers;

use App\Models\Amal;
use App\Models\Fermer;
use App\Models\YerMaydoni;
use App\Support\Jurnal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Konturlar ro'yxati va xaritasiz (hujjat bo'yicha) kiritish */
class YerMaydoniController extends Controller
{
    public function index(Request $r)
    {
        $q = YerMaydoni::ruxsatli()->yengil()->with(['tuman:id,nomi', 'fermer:id,nomi,stir']);
        $this->filtr($q, $r);

        return view('maydonlar.index', [
            'maydonlar' => $q->orderBy('tuman_id')->orderBy('kontur_raqami')->paginate(50)->withQueryString(),
            'tumanlar'  => $this->tumanlar(),
            'fermerlar' => Fermer::ruxsatli()->orderBy('nomi')->get(['id', 'nomi']),
        ]);
    }

    public function eksport(Request $r): StreamedResponse
    {
        $q = YerMaydoni::ruxsatli()->yengil()->with(['tuman:id,nomi', 'fermer:id,nomi,stir']);
        $this->filtr($q, $r);

        return response()->streamDownload(function () use ($q) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF"); // Excel UTF-8 ni to'g'ri ochishi uchun
            fputcsv($f, ['Tuman', 'Kontur raqami', 'Massiv', 'Fermer', 'STIR', 'Ekin turi',
                'Hujjat bo\'yicha, ga', 'Xarita bo\'yicha, ga', 'Ijara boshi', 'Ijara oxiri', 'Chizilgan', 'Izoh'], ';');

            $q->orderBy('tuman_id')->orderBy('kontur_raqami')->chunk(500, function ($qator) use ($f) {
                foreach ($qator as $m) {
                    fputcsv($f, [
                        $m->tuman?->nomi, $m->kontur_raqami, $m->massiv, $m->fermer?->nomi, $m->fermer?->stir,
                        $m->ekin_turi,
                        $m->hujjat_maydon_ga !== null ? str_replace('.', ',', (string) $m->hujjat_maydon_ga) : '',
                        $m->maydon_ga !== null ? str_replace('.', ',', (string) $m->maydon_ga) : '',
                        $m->ijara_boshi?->format('d.m.Y'), $m->ijara_oxiri?->format('d.m.Y'),
                        $m->chizilganmi() ? 'ha' : "yo'q", $m->izoh,
                    ], ';');
                }
            });
            fclose($f);
        }, 'konturlar_' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(Request $r)
    {
        $m = new YerMaydoni(['tuman_id' => $r->integer('tuman_id') ?: auth()->user()->tuman_id]);

        return view('maydonlar.form', [
            'maydon'    => $m,
            'tumanlar'  => $this->tumanlar(),
            'fermerlar' => Fermer::ruxsatli()->orderBy('nomi')->get(['id', 'nomi', 'stir', 'tuman_id']),
            'tarix'     => collect(),
            'amallar'   => collect(),
        ]);
    }

    public function store(Request $r)
    {
        $this->tumanniMajburla($r);
        $tumanId = $r->integer('tuman_id');
        $this->tumanTekshir($tumanId);
        $data = $r->validate(YerMaydoni::qoidalar($tumanId), YerMaydoni::$xabarlar);

        $m = DB::transaction(function () use ($data) {
            $m = YerMaydoni::create($data);
            $m->tarixniYangila(null);

            return $m;
        });
        Jurnal::yoz('yaratildi', $m);

        if ($r->boolean('xaritada_chizish')) {
            return redirect()->route('xarita', ['chizish' => $m->id]);
        }

        return redirect()->route('maydonlar.index', ['tuman_id' => $m->tuman_id])
            ->with('xabar', "Kontur {$m->kontur_raqami} qo'shildi");
    }

    public function edit(YerMaydoni $maydon)
    {
        $this->tumanTekshir($maydon->tuman_id);

        return view('maydonlar.form', [
            'maydon'    => $maydon,
            'tumanlar'  => $this->tumanlar(),
            'fermerlar' => Fermer::ruxsatli()->orderBy('nomi')->get(['id', 'nomi', 'stir', 'tuman_id']),
            'tarix'     => $maydon->tarix()->with(['fermer:id,nomi,stir', 'user:id,name'])->orderByDesc('dan')->orderByDesc('id')->get(),
            'ekinlar'   => $maydon->ekinlar()->with('fermer:id,nomi')->orderByDesc('yil')->orderBy('id')->get(),
            'amallar'   => auth()->user()->can('jurnal')
                ? Amal::with('user:id,name')->where('obyekt', 'YerMaydoni')->where('obyekt_id', $maydon->id)
                    ->orderByDesc('id')->limit(30)->get()
                : collect(),
        ]);
    }

    public function update(Request $r, YerMaydoni $maydon)
    {
        $this->tumanTekshir($maydon->tuman_id);
        $this->tumanniMajburla($r);
        $tumanId = $r->integer('tuman_id');
        $this->tumanTekshir($tumanId);
        $data = $r->validate(YerMaydoni::qoidalar($tumanId, $maydon->id), YerMaydoni::$xabarlar);

        DB::transaction(function () use ($maydon, $data) {
            $eski = $maydon->getOriginal();
            $maydon->fill($data)->save();
            $maydon->tarixniYangila($eski['fermer_id'] ?? null);
            Jurnal::ozgarish($maydon, $eski);
        });

        return redirect()->route('maydonlar.edit', $maydon)->with('xabar', 'Saqlandi');
    }

    public function destroy(YerMaydoni $maydon)
    {
        $this->tumanTekshir($maydon->tuman_id);

        Jurnal::yoz('ochirildi', $maydon, ['fermer_id' => $maydon->fermer_id, 'maydon_ga' => $maydon->maydon_ga]);
        $maydon->delete();

        return redirect()->route('maydonlar.index', ['tuman_id' => $maydon->tuman_id])->with('xabar', "Kontur o'chirildi");
    }

    private function filtr(Builder $q, Request $r): void
    {
        $q->when($r->filled('tuman_id'), fn ($q) => $q->where('yer_maydonlari.tuman_id', $r->integer('tuman_id')))
          ->when($r->filled('fermer_id'), fn ($q) => $q->where('fermer_id', $r->integer('fermer_id')))
          ->when($r->filled('ekin_turi'), fn ($q) => $q->where('ekin_turi', 'like', $r->ekin_turi))
          ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
              ->where('kontur_raqami', 'like', $r->q . '%')
              ->orWhere('massiv', 'like', '%' . $r->q . '%')));

        match ($r->input('holat')) {
            'chizilgan'       => $q->whereNotNull('chegara'),
            'chizilmagan'     => $q->whereNull('chegara'),
            'biriktirilmagan' => $q->whereNull('fermer_id'),
            'farq'            => $q->whereNotNull('chegara')->whereNotNull('hujjat_maydon_ga')
                                   ->whereRaw('ABS(maydon_ga - hujjat_maydon_ga) > GREATEST(0.1, hujjat_maydon_ga * 0.05)'),
            'tugayotgan'      => $q->whereBetween('ijara_oxiri', [today(), today()->addDays(60)]),
            default           => null,
        };
    }
}
