<?php

namespace App\Http\Controllers;

use App\Models\FermerYonalish;
use App\Support\Jurnal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Fermer yo'nalishlari ro'yxati — faqat super admin */
class YonalishController extends Controller
{
    public function index()
    {
        return view('yonalishlar.index', [
            'yonalishlar' => FermerYonalish::withCount('fermerlar')->orderBy('tartib')->orderBy('nomi')->get(),
        ]);
    }

    public function store(Request $r)
    {
        $y = FermerYonalish::create($this->tekshir($r));
        Jurnal::yoz('yaratildi', $y);

        return back()->with('xabar', "Yo'nalish qo'shildi");
    }

    public function update(Request $r, FermerYonalish $yonalish)
    {
        $eski = $yonalish->getOriginal();
        $yonalish->update($this->tekshir($r, $yonalish->id));
        Jurnal::ozgarish($yonalish, $eski);

        return back()->with('xabar', 'Saqlandi');
    }

    public function destroy(FermerYonalish $yonalish)
    {
        $soni = $yonalish->fermerlar()->count();
        Jurnal::yoz('ochirildi', $yonalish, ['fermerlar' => $soni]);
        $yonalish->delete(); // fermerlardan ham olib tashlanadi

        return back()->with('xabar', "Yo'nalish o'chirildi");
    }

    private function tekshir(Request $r, ?int $id = null): array
    {
        $d = $r->validate([
            'nomi'   => ['required', 'string', 'max:191', Rule::unique('fermer_yonalishlari', 'nomi')->ignore($id)],
            'tartib' => 'nullable|integer|min:0|max:999',
            'izoh'   => 'nullable|string|max:255',
        ], [], ['nomi' => "Yo'nalish nomi"]);
        $d['tartib'] = $d['tartib'] ?? 0;

        return $d;
    }
}
