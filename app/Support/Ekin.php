<?php

namespace App\Support;

/** Ekin nomlari: yagona ro'yxat va solishtirish uchun kalit (katta-kichik harf, tutuq belgisi farqi hisobga olinmaydi) */
class Ekin
{
    public const ROYXAT = [
        'Paxta', 'Bug\'doy', 'Sholi', 'Makkajo\'xori', 'Arpa', 'Meva', 'Uzum', 'Sabzavot', 'Kartoshka',
        'Poliz', 'Beda', 'Moyli ekinlar', 'Dukkakli ekinlar', 'Pilla',
    ];

    /** "Bug‘doy", "bug'doy ", "BUGʻDOY" → "bugdoy" */
    public static function kalit(?string $ekin): string
    {
        $s = mb_strtolower(trim((string) $ekin));
        $s = str_replace(["'", '‘', '’', 'ʻ', 'ʼ', '`', '´'], '', $s);

        return preg_replace('/\s+/u', ' ', $s);
    }

    public static function teng(?string $a, ?string $b): bool
    {
        return self::kalit($a) !== '' && self::kalit($a) === self::kalit($b);
    }
}
