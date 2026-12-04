<?php

namespace App\Http\Controllers;

use App\Models\QabulPunkti;
use App\Support\Jurnal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Hosil qabul punktlari — tuman operatori o'z tumani uchun yuritadi (super admin — hammasi) */
class PunktController extends Controller
{
    public function index(Request $r)
    {
        $q = QabulPunkti::ruxsatli()->with('tuman:id,nomi')
            ->when($r->filled('tuman_id'), fn ($q) => $q->where('qabul_punktlari.tuman_id', $r->integer('tuman_id')))
            // Punkt xodimi — faqat o'z punkti
            ->when($r->user()->punktCheklovi() !== null, fn ($q) => $q->whereKey($r->user()->punktCheklovi()))
            ->orderBy('tuman_id')->orderBy('nomi');

        if ($r->expectsJson()) {
            return response()->json($q->get(['id', 'tuman_id', 'nomi', 'turi', 'manzil', 'telefon']));
        }

        return view('punktlar.index', [
            'punktlar' => $q->withCount(['topshirishlar', 'qarzlar'])->get(),
            'tumanlar' => $this->tumanlar(),
        ]);
    }

    public function store(Request $r)
    {
        $p = QabulPunkti::create($this->tekshir($r));
        Jurnal::yoz('yaratildi', $p);

        return back()->with('xabar', "Punkt qo'shildi");
    }

    public function update(Request $r, QabulPunkti $punkt)
    {
        $this->tumanTekshir($punkt->tuman_id);
        $eski = $punkt->getOriginal();
        $punkt->update($this->tekshir($r, $punkt));
        Jurnal::ozgarish($punkt, $eski);

        return back()->with('xabar', 'Saqlandi');
    }

    public function destroy(QabulPunkti $punkt)
    {
        $this->tumanTekshir($punkt->tuman_id);
        if ($punkt->topshirishlar()->exists() || $punkt->qarzlar()->exists()) {
            return back()->with('xato', "Punktda hosil yoki qarz yozuvlari bor — o'chirib bo'lmaydi.");
        }
        Jurnal::yoz('ochirildi', $punkt);
        $punkt->delete();

        return back()->with('xabar', "Punkt o'chirildi");
    }

    private function tekshir(Request $r, ?QabulPunkti $p = null): array
    {
        if ($p) {
            $r->merge(['tuman_id' => $p->tuman_id]);
        } else {
            $this->tumanniMajburla($r);
        }

        $d = $r->validate([
            'tuman_id' => 'required|integer|exists:tumanlar,id',
            'nomi'     => ['required', 'string', 'max:191',
                           Rule::unique('qabul_punktlari', 'nomi')->where('tuman_id', $r->integer('tuman_id'))->ignore($p?->id)],
            'turi'     => 'nullable|string|max:100',
            'manzil'   => 'nullable|string|max:255',
            'telefon'  => 'nullable|string|max:20',
        ], ['nomi.unique' => 'Bu tumanda shunday punkt bor.'], ['nomi' => 'Punkt nomi', 'tuman_id' => 'Tuman']);
        $this->tumanTekshir((int) $d['tuman_id']);

        return $d;
    }
}
