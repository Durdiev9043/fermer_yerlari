<?php

namespace App\Http\Controllers;

use App\Models\Tuman;
use App\Support\Jurnal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Faqat super admin */
class TumanController extends Controller
{
    public function index()
    {
        return view('tumanlar.index', [
            'tumanlar' => Tuman::withCount(['fermerlar', 'maydonlar', 'foydalanuvchilar'])->orderBy('nomi')->get(),
        ]);
    }

    public function store(Request $r)
    {
        $data = $r->validate(['nomi' => 'required|string|max:255|unique:tumanlar,nomi']);
        $t = Tuman::create($data);
        Jurnal::yoz('yaratildi', $t);

        return back()->with('xabar', "Tuman qo'shildi");
    }

    public function update(Request $r, Tuman $tuman)
    {
        $data = $r->validate(['nomi' => ['required', 'string', 'max:255', Rule::unique('tumanlar', 'nomi')->ignore($tuman->id)]]);
        $eski = $tuman->getOriginal();
        $tuman->update($data);
        Jurnal::ozgarish($tuman, $eski);

        return back()->with('xabar', 'Saqlandi');
    }

    public function destroy(Tuman $tuman)
    {
        if ($tuman->fermerlar()->exists() || $tuman->maydonlar()->exists() || $tuman->foydalanuvchilar()->exists()) {
            return back()->with('xato', "Tumanda fermer, kontur yoki foydalanuvchi bor — o'chirib bo'lmaydi.");
        }

        Jurnal::yoz('ochirildi', $tuman);
        $tuman->delete();

        return back()->with('xabar', "Tuman o'chirildi");
    }
}
