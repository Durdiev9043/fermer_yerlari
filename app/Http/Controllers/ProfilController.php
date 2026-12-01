<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProfilController extends Controller
{
    public function forma()
    {
        return view('profil', ['u' => auth()->user()]);
    }

    public function saqlash(Request $r)
    {
        $u = $r->user();

        $data = $r->validate([
            'name'        => 'required|string|max:255',
            'telefon'     => 'nullable|string|max:20',
            'joriy_parol' => 'nullable|required_with:password|current_password',
            'password'    => 'nullable|string|min:8|confirmed',
        ], [
            'joriy_parol.current_password' => "Joriy parol noto'g'ri.",
        ]);

        $u->name = $data['name'];
        $u->telefon = $data['telefon'] ?? null;
        if (! empty($data['password'])) {
            $u->password = $data['password'];
        }
        $u->save();

        return back()->with('xabar', 'Profil saqlandi');
    }
}
