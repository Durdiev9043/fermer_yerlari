<?php

namespace App\Support;

/** Ekin nomlari: yagona ro'yxat va solishtirish uchun kalit (katta-kichik harf, tutuq belgisi farqi hisobga olinmaydi) */
class Ekin
{
    /** Boshlang'ich ro'yxat (faqat birinchi migratsiyada ishlatiladi; keyin ekin_turlari jadvali) */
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

    /**
     * Validatsiya qoidasi: qiymat (vergul bilan bir nechta bo'lishi mumkin) ekin turlari ma'lumotnomasidan bo'lsin.
     * Ishlatish: 'ekin_turi' => ['nullable', Ekin::qoida()]
     */
    public static function qoida(bool $kopMumkin = true): \Closure
    {
        return function (string $attr, $qiymat, \Closure $xato) use ($kopMumkin) {
            $nomlar = $kopMumkin ? array_filter(array_map('trim', explode(',', (string) $qiymat))) : [trim((string) $qiymat)];
            foreach ($nomlar as $n) {
                if (! \App\Models\EkinTuri::top($n, false)) {
                    $xato("«{$n}» ekin turlari ro'yxatida yo'q. Ro'yxatdan tanlang (ro'yxatni super admin yuritadi).");

                    return;
                }
            }
        };
    }

    /** Nomni ma'lumotnomadagi rasmiy yozilishiga keltirish ("bug'doy" → "Bug'doy") */
    public static function rasmiy(string $nom): string
    {
        return \App\Models\EkinTuri::top($nom, false)?->nomi ?? trim($nom);
    }
}
