<?php

namespace App\Support;

use App\Models\Amal;
use App\Models\Tuman;
use Illuminate\Database\Eloquent\Model;

class Jurnal
{
    public static function yoz(string $amal, Model $m, array $tafsilot = []): void
    {
        Amal::create([
            'user_id'   => auth()->id(),
            'tuman_id'  => $m instanceof Tuman ? $m->id : ($m->tuman_id ?? $m->fermer?->tuman_id ?? null),
            'amal'      => $amal,
            'obyekt'    => class_basename($m),
            'obyekt_id' => $m->getKey(),
            'nomi'      => method_exists($m, 'jurnalNomi') ? $m->jurnalNomi() : ($m->kontur_raqami ?? $m->nomi ?? $m->name ?? null),
            'tafsilot'  => $tafsilot ?: null,
            'ip'        => request()->ip(),
        ]);
    }

    /** Saqlangandan keyin chaqiriladi: $eski = saqlashdan oldingi getOriginal() */
    public static function ozgarish(Model $m, array $eski, string $amal = 'tahrirlandi'): void
    {
        $farq = [];

        foreach ($m->getChanges() as $k => $yangi) {
            if (in_array($k, ['updated_at', 'remember_token', 'geojson', 'maydon_ga', 'min_lng', 'min_lat', 'max_lng', 'max_lat'], true)) {
                continue;
            }
            if ($k === 'chegara') {
                $farq[$k] = 'yangilandi';
            } elseif ($k === 'password') {
                $farq[$k] = "o'zgartirildi";
            } else {
                $farq[$k] = [$eski[$k] ?? null, $yangi];
            }
        }

        if ($farq) {
            self::yoz($amal, $m, $farq);
        }
    }

    /** Biror obyektga bog'lanmagan amal (masalan, import) */
    public static function oddiy(string $amal, string $obyekt, ?int $tumanId, array $tafsilot = [], ?string $nomi = null): void
    {
        Amal::create([
            'user_id'  => auth()->id(),
            'tuman_id' => $tumanId,
            'amal'     => $amal,
            'obyekt'   => $obyekt,
            'nomi'     => $nomi,
            'tafsilot' => $tafsilot ?: null,
            'ip'       => request()->ip(),
        ]);
    }
}
