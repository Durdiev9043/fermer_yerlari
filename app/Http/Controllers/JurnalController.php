<?php

namespace App\Http\Controllers;

use App\Models\Amal;
use App\Models\User;
use Illuminate\Http\Request;

class JurnalController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();

        $amallar = Amal::with('user:id,name,login')
            ->when(! $u->superAdminmi(), fn ($q) => $q->where('tuman_id', $u->tuman_id))
            ->when($r->filled('tuman_id'), fn ($q) => $q->where('tuman_id', $r->integer('tuman_id')))
            ->when($r->filled('user_id'), fn ($q) => $q->where('user_id', $r->integer('user_id')))
            ->when($r->filled('obyekt'), fn ($q) => $q->where('obyekt', $r->obyekt))
            ->when($r->filled('amal'), fn ($q) => $q->where('amal', $r->amal))
            ->when($r->filled('q'), fn ($q) => $q->where('nomi', 'like', '%' . $r->q . '%'))
            ->when($r->filled('dan'), fn ($q) => $q->whereDate('created_at', '>=', $r->date('dan')))
            ->when($r->filled('gacha'), fn ($q) => $q->whereDate('created_at', '<=', $r->date('gacha')))
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $foydalanuvchilar = User::when(! $u->superAdminmi(), fn ($q) => $q->where('tuman_id', $u->tuman_id))
            ->orderBy('name')->get(['id', 'name']);

        return view('jurnal.index', [
            'amallar'          => $amallar,
            'foydalanuvchilar' => $foydalanuvchilar,
            'tumanlar'         => $this->tumanlar(),
        ]);
    }
}
