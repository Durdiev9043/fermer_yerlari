<?php

namespace App\Http\Controllers;

use App\Models\FermerToifa;
use App\Support\Jurnal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Fermer toifalari — tuman operatori o'z tumani uchun yuritadi; super admin — hammasi va umumiy toifalar */
class ToifaController extends Controller
{
    public function index()
    {
        return view('toifalar.index', [
            'toifalar' => FermerToifa::ruxsatli()->with('tuman:id,nomi')->withCount('fermerlar')
                ->orderByRaw('tuman_id IS NULL DESC')->orderBy('tuman_id')->orderBy('tartib')->orderBy('nomi')->get(),
            'tumanlar' => $this->tumanlar(),
        ]);
    }

    public function store(Request $r)
    {
        $t = FermerToifa::create($this->tekshir($r));
        Jurnal::yoz('yaratildi', $t);

        return back()->with('xabar', "Toifa qo'shildi");
    }

    public function update(Request $r, FermerToifa $toifa)
    {
        $this->tumanTekshir($toifa->tuman_id);
        $eski = $toifa->getOriginal();
        $toifa->update($this->tekshir($r, $toifa));
        Jurnal::ozgarish($toifa, $eski);

        return back()->with('xabar', 'Saqlandi');
    }

    public function destroy(FermerToifa $toifa)
    {
        $this->tumanTekshir($toifa->tuman_id);
        $soni = $toifa->fermerlar()->count();
        Jurnal::yoz('ochirildi', $toifa, ['fermerlar' => $soni]);
        $toifa->delete(); // fermerlarning toifasi bo'sh qoladi

        return back()->with('xabar', "Toifa o'chirildi" . ($soni ? " ({$soni} ta fermerning toifasi bo'shatildi)" : ''));
    }

    private function tekshir(Request $r, ?FermerToifa $toifa = null): array
    {
        // Tuman operatori — faqat o'z tumani; mavjud toifaning tumani o'zgarmaydi
        if ($toifa) {
            $r->merge(['tuman_id' => $toifa->tuman_id]);
        } else {
            $this->tumanniMajburla($r);
        }
        $tumanId = $r->filled('tuman_id') ? $r->integer('tuman_id') : null;
        // Umumiy toifani (tuman_id = null) faqat super admin kiritadi
        $this->tumanTekshir($tumanId);

        $d = $r->validate([
            'tuman_id' => 'nullable|integer|exists:tumanlar,id',
            'nomi'   => ['required', 'string', 'max:191',
                         Rule::unique('fermer_toifalari', 'nomi')->where('tuman_id', $tumanId)->ignore($toifa?->id)],
            'rang'   => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tartib' => 'nullable|integer|min:0|max:999',
            'izoh'   => 'nullable|string|max:255',
        ], ['nomi.unique' => 'Bu tumanda shunday toifa bor.'], ['nomi' => 'Toifa nomi', 'rang' => 'Rang']);
        $d['tuman_id'] = $tumanId;
        $d['rang'] = $d['rang'] ?? '#6c757d';
        $d['tartib'] = $d['tartib'] ?? 0;

        return $d;
    }
}
