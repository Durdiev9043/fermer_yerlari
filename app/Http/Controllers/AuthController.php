<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function forma()
    {
        return view('auth.login');
    }

    public function kirish(Request $r)
    {
        $d = $r->validate([
            'login'    => 'required|string',
            'password' => 'required|string',
        ]);

        $ok = Auth::attempt(
            ['login' => $d['login'], 'password' => $d['password'], 'faol' => true],
            $r->boolean('eslab_qol')
        );

        if (! $ok) {
            throw ValidationException::withMessages([
                'login' => "Login yoki parol noto'g'ri, yoki foydalanuvchi bloklangan.",
            ]);
        }

        $r->session()->regenerate();
        Auth::user()->forceFill(['oxirgi_kirish' => now()])->save();

        return redirect()->intended(route('dashboard'));
    }

    public function chiqish(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }
}
