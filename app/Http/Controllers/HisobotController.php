<?php

namespace App\Http\Controllers;

use App\Support\Hisobot;
use Illuminate\Http\Request;

/** Jadvalli hisobotlar: ekinlar, toifalar, reja bajarilishi, qarzdorlik, hosil */
class HisobotController extends Controller
{
    public function __invoke(Request $r)
    {
        $tumanId = $r->filled('tuman_id') ? $r->integer('tuman_id') : null;
        if ($tumanId) {
            $this->tumanTekshir($tumanId);
        }
        $yil = $r->filled('yil') ? $r->integer('yil') : null;
        $dan = $r->input('dan') ?: now()->startOfYear()->format('Y-m-d');
        $gacha = $r->input('gacha') ?: today()->format('Y-m-d');

        $h = new Hisobot($r->user(), $tumanId);
        $holat = in_array($r->input('reja_holat'), ['bajargan', 'bajarmagan', 'kiritilmagan'], true) ? $r->input('reja_holat') : null;
        $data = $h->hammasi($yil, $r->input('reja_ekin'), $holat) + ['hosil' => $h->hosil($dan, $gacha)];

        if ($r->expectsJson()) {
            return response()->json($data);
        }

        return view('hisobotlar.index', $data + [
            'tumanlar' => $this->tumanlar(),
            'tumanId'  => $tumanId,
            'bolim'    => $r->input('bolim', 'ekinlar'),
        ]);
    }
}
