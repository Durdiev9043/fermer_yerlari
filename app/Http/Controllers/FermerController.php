<?php

namespace App\Http\Controllers;

use App\Models\EgalikTarixi;
use App\Models\Fermer;
use App\Models\FermerToifa;
use App\Models\FermerYonalish;
use App\Models\PunktQarzi;
use App\Models\QabulPunkti;
use App\Support\HosilXizmati;
use App\Models\YerMaydoni;
use App\Support\Jurnal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FermerController extends Controller
{
    public function index(Request $r)
    {
        $fermerlar = Fermer::ruxsatli()->with(['tuman:id,nomi', 'toifa:id,nomi,rang', 'yonalishlar:id,nomi,tartib'])
            ->withCount('maydonlar')
            ->withSum('maydonlar', 'hujjat_maydon_ga')
            ->withSum('maydonlar', 'maydon_ga')
            ->withCount(['topshiriqlar as faol_topshiriq_count' => fn ($q) => $q->where('bajarildi', false)])
            ->when($r->filled('toifa_id'), fn ($q) => $r->input('toifa_id') === 'yoq'
                ? $q->whereNull('toifa_id') : $q->where('toifa_id', $r->integer('toifa_id')))
            ->when($r->filled('yonalish_id'), fn ($q) => $q->whereHas('yonalishlar', fn ($y) => $y->where('fermer_yonalishlari.id', $r->integer('yonalish_id'))))
            ->when($r->input('filtr') === 'qarzdor', fn ($q) => $q->where('soliq_qarzi', '>', 0))
            ->when($r->input('filtr') === 'topshiriq', fn ($q) => $q->whereHas('topshiriqlar', fn ($t) => $t->where('bajarildi', false)))
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('nomi', 'like', '%' . $r->q . '%')
                ->orWhere('stir', 'like', $r->q . '%')
                ->orWhere('rahbar', 'like', '%' . $r->q . '%')))
            ->when($r->filled('tuman_id'), fn ($q) => $q->where('tuman_id', $r->integer('tuman_id')))
            ->orderBy('nomi')
            ->paginate(30)
            ->withQueryString();

        return view('fermerlar.index', [
            'fermerlar' => $fermerlar,
            'tumanlar'  => $this->tumanlar(),
            'toifalar'  => FermerToifa::ruxsatli()->orderBy('tartib')->orderBy('nomi')->get(),
            'yonalishlar' => FermerYonalish::orderBy('tartib')->orderBy('nomi')->get(['id', 'nomi']),
        ]);
    }

    public function show(Fermer $fermer)
    {
        $this->tumanTekshir($fermer->tuman_id);

        $fermer->load(['tuman:id,nomi', 'toifa', 'yonalishlar', 'rejalar', 'topshiriqlar' => fn ($q) => $q->with('user:id,name')->muhimlikBoyicha()]);
        $maydonlar = YerMaydoni::yengil()->where('fermer_id', $fermer->id)->orderBy('kontur_raqami')->get();
        $tarix = EgalikTarixi::with('maydon:id,kontur_raqami')
            ->where('fermer_id', $fermer->id)->orderByDesc('dan')->get();

        // Hosil topshirish va punkt qarzlari
        $hosilJami = HosilXizmati::yillikJami($fermer->id, (int) now()->year);
        $punktQarzlari = HosilXizmati::punktQarzlari($fermer->id);
        $hosillar = $fermer->hosillar()->with('punkt:id,nomi')->orderByDesc('sana')->orderByDesc('id')->limit(15)->get();
        $qarzYozuvlari = PunktQarzi::with('punkt:id,nomi')->where('fermer_id', $fermer->id)->orderByDesc('sana')->get();
        $punktlar = QabulPunkti::where('tuman_id', $fermer->tuman_id)
            ->when(auth()->user()->punktCheklovi() !== null, fn ($q) => $q->whereKey(auth()->user()->punktCheklovi()))
            ->orderBy('nomi')->get(['id', 'nomi', 'tuman_id']);
        $buYilEkinlar = \App\Support\HosilXizmati::ekinMaydonlari($fermer->id, (int) now()->year);

        return view('fermerlar.show', compact(
            'fermer', 'maydonlar', 'tarix', 'hosilJami', 'punktQarzlari', 'hosillar', 'qarzYozuvlari', 'punktlar', 'buYilEkinlar'
        ));
    }

    public function create()
    {
        return view('fermerlar.form', ['fermer' => new Fermer(), 'tumanlar' => $this->tumanlar(), 'toifalar' => $this->toifalar(), 'yonalishlar' => $this->yonalishlar()]);
    }

    public function store(Request $r)
    {
        $data = $this->tekshir($r);
        $this->tumanTekshir((int) $data['tuman_id']);

        $yonalishlar = $this->yonalishIdlar($r);
        $fermer = Fermer::create($data);
        $fermer->yonalishlar()->sync($yonalishlar);
        Jurnal::yoz('yaratildi', $fermer, array_filter(['yonalishlar' => $fermer->yonalishlar()->pluck('nomi')->implode(', ')]));

        return redirect()->route('fermerlar.show', $fermer)->with('xabar', "Fermer qo'shildi");
    }

    public function edit(Fermer $fermer)
    {
        $this->tumanTekshir($fermer->tuman_id);

        return view('fermerlar.form', ['fermer' => $fermer, 'tumanlar' => $this->tumanlar(), 'toifalar' => $this->toifalar(), 'yonalishlar' => $this->yonalishlar()]);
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
        $eskiYonalish = $fermer->yonalishlar()->pluck('nomi')->implode(', ');
        $fermer->update($data);
        $fermer->yonalishlar()->sync($this->yonalishIdlar($r));
        Jurnal::ozgarish($fermer, $eski);
        $yangiYonalish = $fermer->yonalishlar()->pluck('nomi')->implode(', ');
        if ($eskiYonalish !== $yangiYonalish) {
            Jurnal::yoz('tahrirlandi', $fermer, ['yonalishlar' => [$eskiYonalish ?: null, $yangiYonalish ?: null]]);
        }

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

    /** Formadan kelgan yo'nalishlar (validatsiyadan o'tgan) */
    private function yonalishIdlar(Request $r): array
    {
        return array_values(array_unique(array_map('intval', (array) $r->input('yonalishlar', []))));
    }

    private function yonalishlar()
    {
        return FermerYonalish::orderBy('tartib')->orderBy('nomi')->get(['id', 'nomi']);
    }

    /** Formadagi toifalar: foydalanuvchi tumanlariniki + umumiy (tanlangan tumanga qarab JS filtrlaydi) */
    private function toifalar()
    {
        return FermerToifa::ruxsatli()->orderBy('tartib')->orderBy('nomi')->get(['id', 'nomi', 'tuman_id']);
    }

    private function tekshir(Request $r, ?int $id = null): array
    {
        $this->tumanniMajburla($r);
        // "12 500 000,50" ko'rinishidagi summani songa keltirish
        if ($r->filled('soliq_qarzi')) {
            $r->merge(['soliq_qarzi' => str_replace([' ', "\u{00A0}", ','], ['', '', '.'], (string) $r->input('soliq_qarzi'))]);
        }

        $d = $r->validate([
            'nomi'     => 'required|string|max:255',
            'stir'     => ['required', 'digits:9', Rule::unique('fermerlar', 'stir')->ignore($id)],
            'rahbar'   => 'nullable|string|max:255',
            'telefon'  => 'nullable|string|max:20',
            'tuman_id' => 'required|integer|exists:tumanlar,id',
            'izoh'     => 'nullable|string|max:1000',
            // Toifa fermer tumaniga tegishli yoki umumiy bo'lishi kerak
            'toifa_id'         => ['nullable', 'integer', Rule::exists('fermer_toifalari', 'id')->where(fn ($q) => $q
                ->where('tuman_id', $r->integer('tuman_id'))->orWhereNull('tuman_id'))],
            'yonalishlar'      => 'nullable|array',
            'yonalishlar.*'    => 'integer|exists:fermer_yonalishlari,id',
            'soliq_qarzi'      => 'nullable|numeric|min:0',
            'soliq_qarzi_sana' => 'nullable|date',
        ], ['toifa_id.exists' => 'Tanlangan toifa fermer tumaniga tegishli emas.'],
           ['nomi' => 'Nomi', 'stir' => 'STIR', 'tuman_id' => 'Tuman', 'soliq_qarzi' => 'Soliq qarzi']);

        // Toifani faqat tuman rahbari va tuman operatori (hamda super admin) belgilaydi
        if (! $r->user()->can('toifa.belgilash')) {
            unset($d['toifa_id']);
        }
        unset($d['yonalishlar']); // alohida sync() qilinadi

        return $d;
    }
}
