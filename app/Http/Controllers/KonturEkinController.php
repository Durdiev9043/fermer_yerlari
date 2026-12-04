<?php

namespace App\Http\Controllers;

use App\Models\KonturEkin;
use App\Models\YerMaydoni;
use App\Support\HosilXizmati;
use App\Support\Jurnal;
use App\Support\KonturEkinXizmati;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Konturga yil bo'yicha ekilgan ekinlar */
class KonturEkinController extends Controller
{
    public function store(Request $r, YerMaydoni $maydon)
    {
        $this->tumanTekshir($maydon->tuman_id);
        if ($r->filled('maydon_ga')) {
            $r->merge(['maydon_ga' => str_replace([' ', ','], ['', '.'], (string) $r->input('maydon_ga'))]);
        }

        $d = $r->validate([
            'yil'          => 'required|integer|min:2000|max:' . (now()->year + 1),
            'ekin_turi_id' => 'nullable|integer',
            'ekin'         => ['required_without:ekin_turi_id', 'nullable', 'string', 'max:100'],
            'navi'         => 'nullable|string|max:100',
            'maydon_ga'    => 'nullable|numeric|gt:0|max:100000',
            'ekilgan_sana' => 'nullable|date',
            'izoh'         => 'nullable|string|max:255',
        ], [], ['yil' => 'Yil', 'ekin' => 'Ekin', 'maydon_ga' => 'Maydon', 'navi' => 'Navi']);
        $tur = \App\Models\EkinTuri::top($d['ekin_turi_id'] ?? $d['ekin'] ?? null);
        if (! $tur) {
            throw ValidationException::withMessages(['ekin' => "Ekin turlari ro'yxatidan tanlang."]);
        }
        $d['ekin_turi_id'] = $tur->id;
        $d['ekin'] = $tur->nomi;

        // Konturdan katta maydon kiritilmasin (5% xatolik bilan)
        $konturGa = $maydon->maydon_ga ?: $maydon->hujjat_maydon_ga;
        if ($konturGa && isset($d['maydon_ga'])) {
            $band = (float) KonturEkin::where('yer_maydoni_id', $maydon->id)->where('yil', $d['yil'])->sum('maydon_ga');
            if ($band + $d['maydon_ga'] > $konturGa * 1.05 + 0.01) {
                throw ValidationException::withMessages(['maydon_ga' => "Kontur maydoni {$konturGa} ga; shu yil ekinlari jami undan oshib ketadi."]);
            }
        }

        $e = KonturEkin::create($d + [
            'yer_maydoni_id' => $maydon->id,
            'tuman_id'       => $maydon->tuman_id,
            'fermer_id'      => $maydon->fermer_id,
            'user_id'        => auth()->id(),
        ]);
        $this->keyin($e);
        Jurnal::yoz('yaratildi', $e, ['kontur' => $maydon->kontur_raqami, 'maydon_ga' => $e->maydon_ga]);

        if ($r->expectsJson()) {
            return response()->json($e->toApi(), 201);
        }

        return back()->with('xabar', "Ekin qo'shildi: {$e->yil}-yil, {$e->ekin}");
    }

    public function destroy(Request $r, KonturEkin $ekin)
    {
        $this->tumanTekshir($ekin->tuman_id);
        Jurnal::yoz('ochirildi', $ekin);
        $ekin->delete();
        $this->keyin($ekin);

        return $r->expectsJson() ? response()->json(['ok' => true]) : back()->with('xabar', "Ekin yozuvi o'chirildi");
    }

    /** Konturdagi "ekin turi" va fermerning ga birlikdagi rejasini yangilash */
    private function keyin(KonturEkin $e): void
    {
        if ($e->yil === (int) now()->year) {
            KonturEkinXizmati::ekinTuriniYangila($e->yer_maydoni_id);
        }
        HosilXizmati::rejaniYangila($e->fermer_id, $e->yil, $e->ekin);
    }
}
