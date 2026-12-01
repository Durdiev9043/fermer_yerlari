<?php

namespace App\Http\Controllers;

use App\Models\Tuman;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /** Foydalanuvchi shu tuman ma'lumotiga tegishli bo'lmasa — 403 */
    protected function tumanTekshir(?int $tumanId): void
    {
        abort_unless(auth()->user()->tumanRuxsati($tumanId), 403, "Bu tuman ma'lumotlariga ruxsatingiz yo'q.");
    }

    /** Super admin bo'lmasa, so'rovdagi tuman_id ni foydalanuvchining tumaniga almashtirish */
    protected function tumanniMajburla(Request $r): void
    {
        $u = auth()->user();

        if (! $u->superAdminmi()) {
            $r->merge(['tuman_id' => $u->tuman_id]);
        }
    }

    /** Foydalanuvchiga ko'rinadigan tumanlar */
    protected function tumanlar(): Collection
    {
        return Tuman::ruxsatli()->orderBy('nomi')->get(['id', 'nomi']);
    }
}
