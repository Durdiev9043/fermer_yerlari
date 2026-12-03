<?php

namespace App\Http\Controllers;

use App\Models\Tuman;
use App\Models\Viloyat;
use App\Support\Jurnal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Hududlar: viloyatlar va tumanlar (faqat super admin) */
class TumanController extends Controller
{
    public function index()
    {
        return view('tumanlar.index', [
            'viloyatlar' => Viloyat::withCount(['tumanlar', 'foydalanuvchilar'])->orderBy('nomi')->get(),
            'tumanlar'   => Tuman::with('viloyat:id,nomi')
                ->withCount(['fermerlar', 'maydonlar', 'foydalanuvchilar'])
                ->get()
                ->sortBy(fn ($t) => ($t->viloyat?->nomi ?? 'яяя') . '|' . $t->nomi),
        ]);
    }

    // ---------- Viloyatlar ----------

    public function viloyatStore(Request $r)
    {
        $d = $r->validate(['nomi' => 'required|string|max:191|unique:viloyatlar,nomi'], [], ['nomi' => 'Viloyat nomi']);
        $v = Viloyat::create($d);
        Jurnal::yoz('yaratildi', $v);

        return back()->with('xabar', "Viloyat qo'shildi");
    }

    public function viloyatUpdate(Request $r, Viloyat $viloyat)
    {
        $d = $r->validate(['nomi' => ['required', 'string', 'max:191', Rule::unique('viloyatlar', 'nomi')->ignore($viloyat->id)]]);
        $eski = $viloyat->getOriginal();
        $viloyat->update($d);
        Jurnal::ozgarish($viloyat, $eski);

        return back()->with('xabar', 'Saqlandi');
    }

    public function viloyatDestroy(Viloyat $viloyat)
    {
        if ($viloyat->tumanlar()->exists() || $viloyat->foydalanuvchilar()->exists()) {
            return back()->with('xato', "Viloyatda tuman yoki foydalanuvchi bor — o'chirib bo'lmaydi.");
        }

        Jurnal::yoz('ochirildi', $viloyat);
        $viloyat->delete();

        return back()->with('xabar', "Viloyat o'chirildi");
    }

    // ---------- Tumanlar ----------

    public function store(Request $r)
    {
        $d = $r->validate([
            'viloyat_id' => 'required|integer|exists:viloyatlar,id',
            'nomi'       => ['required', 'string', 'max:191', Rule::unique('tumanlar', 'nomi')->where('viloyat_id', $r->integer('viloyat_id'))],
        ], ['nomi.unique' => 'Bu viloyatda shunday tuman bor.'], ['nomi' => 'Tuman nomi', 'viloyat_id' => 'Viloyat']);

        $t = Tuman::create($d);
        Jurnal::yoz('yaratildi', $t);

        return back()->with('xabar', "Tuman qo'shildi");
    }

    public function update(Request $r, Tuman $tuman)
    {
        $d = $r->validate([
            'viloyat_id' => 'required|integer|exists:viloyatlar,id',
            'nomi'       => ['required', 'string', 'max:191',
                             Rule::unique('tumanlar', 'nomi')->where('viloyat_id', $r->integer('viloyat_id'))->ignore($tuman->id)],
        ], ['nomi.unique' => 'Bu viloyatda shunday tuman bor.']);

        $eski = $tuman->getOriginal();
        $tuman->update($d);
        Jurnal::ozgarish($tuman, $eski);

        // Tuman foydalanuvchilarining viloyati ham yangilanadi
        $tuman->foydalanuvchilar()->update(['viloyat_id' => $tuman->viloyat_id]);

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
