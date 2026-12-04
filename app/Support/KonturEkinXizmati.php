<?php

namespace App\Support;

use App\Models\KonturEkin;
use App\Models\YerMaydoni;
use Illuminate\Support\Facades\DB;

/** Kontur ekinlari va konturdagi "ekin turi" maydonini bir-biriga moslash */
class KonturEkinXizmati
{
    /** Konturning "ekin turi" ustuni = shu yil ekilgan ekinlar ("Bug'doy, Sabzavot") */
    public static function ekinTuriniYangila(int $maydonId): void
    {
        $ekinlar = KonturEkin::where('yer_maydoni_id', $maydonId)->where('yil', now()->year)
            ->orderBy('id')->pluck('ekin')->unique()->implode(', ');

        DB::table('yer_maydonlari')->where('id', $maydonId)
            ->update(['ekin_turi' => $ekinlar === '' ? null : mb_substr($ekinlar, 0, 50)]);
    }

    /**
     * Kontur formasi / xarita / import / mobil ilovada "ekin turi" o'zgartirilsa —
     * joriy yil ekinlari shu ro'yxatga moslanadi (mos keladigan yozuvlar saqlanadi, qolganlari o'chadi).
     */
    public static function ekinTuridan(YerMaydoni $m): void
    {
        $yil = (int) now()->year;
        $yangi = collect(explode(',', (string) $m->ekin_turi))->map(fn ($e) => trim($e))->filter()
            ->map(fn ($e) => Ekin::rasmiy($e))->unique(fn ($e) => Ekin::kalit($e));
        $mavjud = KonturEkin::where('yer_maydoni_id', $m->id)->where('yil', $yil)->get();

        foreach ($mavjud as $e) {
            if (! $yangi->contains(fn ($n) => Ekin::teng($n, $e->ekin))) {
                $e->delete();
            }
        }
        foreach ($yangi as $n) {
            if (! $mavjud->contains(fn ($e) => Ekin::teng($n, $e->ekin))) {
                KonturEkin::create([
                    'yer_maydoni_id' => $m->id,
                    'tuman_id'       => $m->tuman_id,
                    'fermer_id'      => $m->fermer_id,
                    'yil'            => $yil,
                    'ekin'           => $n,
                    'ekin_turi_id'   => \App\Models\EkinTuri::top($n, false)?->id,
                    'user_id'        => auth()->id(),
                ]);
            }
        }

        HosilXizmati::rejaniYangila($m->fermer_id, $yil);
    }

    /** Kontur boshqa fermerga o'tsa — joriy yil ekinlari yangi egaga o'tadi, ikkala fermer rejasi qayta hisoblanadi */
    public static function egasiOzgardi(YerMaydoni $m, ?int $eskiFermerId): void
    {
        $yil = (int) now()->year;
        KonturEkin::where('yer_maydoni_id', $m->id)->where('yil', $yil)->update(['fermer_id' => $m->fermer_id]);
        HosilXizmati::rejaniYangila($eskiFermerId, $yil);
        HosilXizmati::rejaniYangila($m->fermer_id, $yil);
    }
}
