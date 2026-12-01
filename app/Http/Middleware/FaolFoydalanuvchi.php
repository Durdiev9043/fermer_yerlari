<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Bloklangan foydalanuvchini darhol tizimdan chiqaradi */
class FaolFoydalanuvchi
{
    public function handle(Request $r, Closure $next)
    {
        if ($r->user() && ! $r->user()->faol) {
            // Mobil ilova (token bilan): tokenni bekor qilib, 401 qaytaramiz
            if ($r->expectsJson() && $r->bearerToken()) {
                $token = $r->user()->currentAccessToken();
                if ($token && method_exists($token, 'delete')) {
                    $token->delete();
                }

                return response()->json(['message' => 'Foydalanuvchi bloklangan.'], 401);
            }

            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['login' => 'Foydalanuvchi bloklangan.']);
        }

        return $next($r);
    }
}
