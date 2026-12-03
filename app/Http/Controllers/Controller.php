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

    /**
     * Tuman darajasidagi foydalanuvchi uchun so'rovdagi tuman_id ni o'z tumaniga almashtirish.
     * Viloyat rollari va super admin tumanni o'zi tanlaydi (tumanTekshir() bilan tekshiriladi).
     */
    protected function tumanniMajburla(Request $r): void
    {
        $u = auth()->user();

        if ($u->daraja() === 'tuman') {
            $r->merge(['tuman_id' => $u->tuman_id]);
        }
    }

    /**
     * Foydalanuvchiga ko'rinadigan tumanlar.
     * Bir nechta viloyat ko'rinsa, nomi "Viloyat / Tuman" ko'rinishida beriladi (faqat ko'rsatish uchun).
     */
    protected function tumanlar(): Collection
    {
        $t = Tuman::ruxsatli()->with('viloyat:id,nomi')
            ->leftJoin('viloyatlar', 'viloyatlar.id', '=', 'tumanlar.viloyat_id')
            ->orderBy('viloyatlar.nomi')->orderBy('tumanlar.nomi')
            ->get(['tumanlar.id', 'tumanlar.nomi', 'tumanlar.viloyat_id']);

        if ($t->pluck('viloyat_id')->unique()->count() > 1) {
            foreach ($t as $x) {
                $x->setAttribute('nomi', ($x->viloyat?->nomi ?? 'Viloyatsiz') . ' / ' . $x->nomi);
            }
        }

        return $t;
    }
}
