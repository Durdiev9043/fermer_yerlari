<?php

namespace App\Http\Controllers;

use App\Models\EgalikTarixi;
use App\Models\Fermer;
use App\Models\YerMaydoni;
use App\Support\Jurnal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FermerController extends Controller
{
    public function index(Request $r)
    {
        $fermerlar = Fermer::ruxsatli()->with('tuman:id,nomi')
            ->withCount('maydonlar')
            ->withSum('maydonlar', 'hujjat_maydon_ga')
            ->withSum('maydonlar', 'maydon_ga')
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('nomi', 'like', '%' . $r->q . '%')
                ->orWhere('stir', 'like', $r->q . '%')
                ->orWhere('rahbar', 'like', '%' . $r->q . '%')))
            ->when($r->filled('tuman_id'), fn ($q) => $q->where('tuman_id', $r->integer('tuman_id')))
            ->orderBy('nomi')
            ->paginate(30)
            ->withQueryString();

        return view('fermerlar.index', ['fermerlar' => $fermerlar, 'tumanlar' => $this->tumanlar()]);
    }

    public function show(Fermer $fermer)
    {
        $this->tumanTekshir($fermer->tuman_id);

        $fermer->load('tuman:id,nomi');
        $maydonlar = YerMaydoni::yengil()->where('fermer_id', $fermer->id)->orderBy('kontur_raqami')->get();
        $tarix = EgalikTarixi::with('maydon:id,kontur_raqami')
            ->where('fermer_id', $fermer->id)->orderByDesc('dan')->get();

        return view('fermerlar.show', compact('fermer', 'maydonlar', 'tarix'));
    }

    public function create()
    {
        return view('fermerlar.form', ['fermer' => new Fermer(), 'tumanlar' => $this->tumanlar()]);
    }

    public function store(Request $r)
    {
        $data = $this->tekshir($r);
        $this->tumanTekshir((int) $data['tuman_id']);

        $fermer = Fermer::create($data);
        Jurnal::yoz('yaratildi', $fermer);

        return redirect()->route('fermerlar.show', $fermer)->with('xabar', "Fermer qo'shildi");
    }

    public function edit(Fermer $fermer)
    {
        $this->tumanTekshir($fermer->tuman_id);

        return view('fermerlar.form', ['fermer' => $fermer, 'tumanlar' => $this->tumanlar()]);
    }

    public function update(Request $r, Fermer $fermer)
    {
        $this->tumanTekshir($fermer->tuman_id);
        $data = $this->tekshir($r, $fermer->id);
        $this->tumanTekshir((int) $data['tuman_id']);

        if ((int) $data['tuman_id'] !== (int) $fermer->tuman_id && $fermer->maydonlar()->exists()) {
            return back()->withInput()->with('xato', "Fermerga yer biriktirilgan, uning tumanini o'zgartirib bo'lmaydi.");
        }

        $eski = $fermer->getOriginal();
        $fermer->update($data);
        Jurnal::ozgarish($fermer, $eski);

        return redirect()->route('fermerlar.show', $fermer)->with('xabar', 'Saqlandi');
    }

    public function destroy(Fermer $fermer)
    {
        $this->tumanTekshir($fermer->tuman_id);

        if ($fermer->maydonlar()->exists()) {
            return back()->with('xato', "Bu fermerga yer biriktirilgan. Avval yerlarni boshqa fermerga o'tkazing.");
        }

        Jurnal::yoz('ochirildi', $fermer, ['stir' => $fermer->stir]);
        $fermer->delete();

        return redirect()->route('fermerlar.index')->with('xabar', "Fermer o'chirildi");
    }

    private function tekshir(Request $r, ?int $id = null): array
    {
        $this->tumanniMajburla($r);

        return $r->validate([
            'nomi'     => 'required|string|max:255',
            'stir'     => ['required', 'digits:9', Rule::unique('fermerlar', 'stir')->ignore($id)],
            'rahbar'   => 'nullable|string|max:255',
            'telefon'  => 'nullable|string|max:20',
            'tuman_id' => 'required|integer|exists:tumanlar,id',
            'izoh'     => 'nullable|string|max:1000',
        ], [], ['nomi' => 'Nomi', 'stir' => 'STIR', 'tuman_id' => 'Tuman']);
    }
}
