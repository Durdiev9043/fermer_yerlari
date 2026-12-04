<?php

namespace App\Http\Controllers;

use App\Models\Fermer;
use App\Models\FermerReja;
use App\Support\Jurnal;
use Illuminate\Http\Request;

/** Fermerning yillik rejalari: qo'shish (yoki shu yil + ko'rsatkich bo'lsa yangilash), o'chirish */
class RejaController extends Controller
{
    public function store(Request $r, Fermer $fermer)
    {
        $this->tumanTekshir($fermer->tuman_id);
        foreach (['reja', 'bajarildi'] as $k) {
            if ($r->filled($k)) {
                $r->merge([$k => str_replace([' ', ','], ['', '.'], (string) $r->input($k))]);
            }
        }

        $d = $r->validate([
            'yil'        => 'required|integer|min:2000|max:2100',
            'korsatkich' => ['required', 'string', 'max:100', \App\Support\Ekin::qoida(false)],
            'birlik'     => 'required|string|max:20',
            'reja'       => 'required|numeric|min:0',
            'bajarildi'  => 'nullable|numeric|min:0',
            'izoh'       => 'nullable|string|max:255',
        ], [], [
            'yil' => 'Yil', 'korsatkich' => 'Ko\'rsatkich', 'birlik' => 'Birlik', 'reja' => 'Reja', 'bajarildi' => 'Bajarildi',
        ]);

        $reja = FermerReja::firstOrNew([
            'fermer_id'  => $fermer->id,
            'yil'        => $d['yil'],
            'korsatkich' => \App\Support\Ekin::rasmiy($d['korsatkich']),
        ]);
        $yangi = ! $reja->exists;
        $eski = $reja->getOriginal();
        $reja->fill(['korsatkich' => \App\Support\Ekin::rasmiy($d['korsatkich'])] + $d);
        if (array_key_exists('bajarildi', $d) && $r->filled('bajarildi')) {
            $reja->hosildan = false;
        }
        $reja->save();
        // Birligi tonna/sentner/kg bo'lsa — punktga topshirilgan hosildan, ga bo'lsa — ekilgan maydondan
        \App\Support\HosilXizmati::bittaReja($reja);
        $reja->refresh();

        if ($yangi) {
            Jurnal::yoz('yaratildi', $reja, ['fermer' => $fermer->nomi, 'reja' => $reja->reja, 'bajarildi' => $reja->bajarildi]);
        } else {
            Jurnal::ozgarish($reja, $eski);
        }

        if ($r->expectsJson()) {
            return response()->json($reja->toApi(), $yangi ? 201 : 200);
        }

        return redirect()->route('fermerlar.show', $fermer)->withFragment('rejalar')
            ->with('xabar', $yangi ? "Reja qo'shildi" : 'Reja yangilandi');
    }

    public function destroy(FermerReja $reja)
    {
        $fermer = $reja->fermer;
        $this->tumanTekshir($fermer->tuman_id);

        Jurnal::yoz('ochirildi', $reja, ['fermer' => $fermer->nomi, 'reja' => $reja->reja, 'bajarildi' => $reja->bajarildi]);
        $reja->delete();

        return redirect()->route('fermerlar.show', $fermer)->withFragment('rejalar')->with('xabar', "Reja o'chirildi");
    }
}
