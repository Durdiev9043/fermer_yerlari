<?php

namespace App\Support;

use App\Models\EkinTuri;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Hosil / qarz formasidagi sinf qatorlari: qatorlar[i][sinf|miqdor|narx|summa].
 * Qatorlar bo'lmasa — formaning o'zidagi bitta sinf/miqdor/narx/summa ishlatiladi (eski mobil ilova bilan moslik).
 */
class SinfQatorlari
{
    /** @return array<int, array{sinf: ?string, miqdor: ?float, narx: ?float, summa: ?float}> */
    public static function oqi(Request $r): array
    {
        $xom = $r->input('qatorlar');
        if (! is_array($xom) || $xom === []) {
            $xom = [$r->only(['sinf', 'miqdor', 'narx', 'summa'])];
        }

        $natija = [];
        foreach (array_values($xom) as $i => $q) {
            if (! is_array($q)) {
                continue;
            }
            $qator = ['sinf' => trim((string) ($q['sinf'] ?? '')) ?: null];
            foreach (['miqdor', 'narx', 'summa'] as $k) {
                $v = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], trim((string) ($q[$k] ?? '')));
                if ($v !== '' && (! is_numeric($v) || $v < 0)) {
                    throw ValidationException::withMessages(['qatorlar' => ($i + 1) . "-qator: «{$q[$k]}» son emas."]);
                }
                $qator[$k] = $v === '' ? null : (float) $v;
            }
            // Butunlay bo'sh qator (formadagi ortiqcha satr) — tashlab yuboriladi
            if ($qator['miqdor'] === null && $qator['summa'] === null && $qator['narx'] === null) {
                continue;
            }
            $natija[] = $qator;
        }

        return $natija;
    }

    /** Sinf ekinning sinflaridan bo'lsin; ekinda sinflar bo'lsa — majburiy. Narx bo'sh bo'lsa sinfning tavsiya narxi qo'yiladi. */
    public static function sinfniTekshir(EkinTuri $tur, array &$qator, int $i): void
    {
        if ($tur->sinflar->isEmpty()) {
            $qator['sinf'] = null;

            return;
        }
        $sinf = $qator['sinf'] === null ? null
            : $tur->sinflar->first(fn ($s) => mb_strtolower($s->nomi) === mb_strtolower($qator['sinf']));
        if (! $sinf) {
            throw ValidationException::withMessages(['qatorlar' => ($i + 1) . "-qator: {$tur->nomi} sinfini tanlang ("
                . $tur->sinflar->pluck('nomi')->implode(', ') . ').']);
        }
        $qator['sinf'] = $sinf->nomi;
        $qator['narx'] ??= $sinf->narx;
    }
}
