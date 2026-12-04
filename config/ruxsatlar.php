<?php

/*
|--------------------------------------------------------------------------
| Rollar va ruxsatlar
|--------------------------------------------------------------------------
| daraja — foydalanuvchi qaysi hududni ko'radi:
|   respublika – barcha viloyat va tumanlar (super admin)
|   viloyat    – o'z viloyatidagi barcha tumanlar
|   tuman      – faqat o'z tumani
|
| ruxsatlar — nimalar qila oladi:
|   korish           – bosh sahifa, xarita, konturlar, fermerlar, topshiriqlarni ko'rish
|   fermer.tahrir    – fermer, soliq qarzi, rejalar va topshiriqlarni kiritish
|   maydon.tahrir    – kontur qo'shish, xaritada chizish, tahrirlash
|   ochirish         – fermer, kontur va topshiriqlarni o'chirish
|   import           – CSV (Excel) va GeoJSON fayldan import
|   foydalanuvchilar – o'z hududidagi foydalanuvchilarni boshqarish ("yaratadi" ro'yxatidagi rollar)
|   jurnal           – kim nima o'zgartirganini ko'rish
|   tumanlar         – viloyat va tumanlar ro'yxatini boshqarish (faqat super admin)
|   toifalar         – o'z tumani fermer toifalari ro'yxatini yuritish (tuman operatori; super admin — hammasi)
|   yonalishlar      – fermer yo'nalishlari ro'yxatini boshqarish (faqat super admin)
|   toifa.belgilash  – fermerga toifa belgilash (tuman rahbari va tuman operatori)
|   punktlar         – o'z tumani hosil qabul punktlari ro'yxatini yuritish (tuman operatori; super admin — hammasi)
|   ekin_turlari     – ekin turlari va sinflari ma'lumotnomasi (faqat super admin)
|   hosil            – hosil topshirish va punktdan olingan qarzni kiritish
|                      (punkt xodimi — faqat o'z punkti bo'yicha)
|
| yaratadi — shu roldagi foydalanuvchi qaysi rollardagi foydalanuvchilarni yarata oladi
*/

return [

    'rollar' => [
        'super_admin' => [
            'nomi'      => 'Super admin',
            'daraja'    => 'respublika',
            'ruxsatlar' => ['*'],
            'yaratadi'  => ['*'],
        ],

        // ---- Viloyat darajasi ----
        'viloyat_rahbari' => [
            'nomi'      => 'Viloyat rahbari',
            'daraja'    => 'viloyat',
            'ruxsatlar' => ['korish', 'fermer.tahrir', 'hosil', 'maydon.tahrir', 'ochirish', 'import', 'foydalanuvchilar', 'jurnal'],
            'yaratadi'  => ['viloyat_operatori', 'viloyat_xodimi', 'tuman_rahbari', 'operator', 'xodim', 'punkt_xodimi'],
        ],
        'viloyat_operatori' => [
            'nomi'      => 'Viloyat operatori',
            'daraja'    => 'viloyat',
            'ruxsatlar' => ['korish', 'fermer.tahrir', 'hosil', 'maydon.tahrir', 'import'],
            'yaratadi'  => [],
        ],
        'viloyat_xodimi' => [
            'nomi'      => 'Viloyat xodimi',
            'daraja'    => 'viloyat',
            'ruxsatlar' => ['korish'],
            'yaratadi'  => [],
        ],

        // ---- Tuman darajasi ----
        'tuman_rahbari' => [
            'nomi'      => 'Tuman rahbari',
            'daraja'    => 'tuman',
            'ruxsatlar' => ['korish', 'fermer.tahrir', 'hosil', 'toifa.belgilash', 'maydon.tahrir', 'ochirish', 'import', 'foydalanuvchilar', 'jurnal'],
            'yaratadi'  => ['operator', 'xodim', 'punkt_xodimi'],
        ],
        'operator' => [
            'nomi'      => 'Tuman operatori',
            'daraja'    => 'tuman',
            'ruxsatlar' => ['korish', 'fermer.tahrir', 'hosil', 'toifa.belgilash', 'toifalar', 'punktlar', 'maydon.tahrir', 'import'],
            'yaratadi'  => [],
        ],
        'xodim' => [
            'nomi'      => 'Tuman xodimi',
            'daraja'    => 'tuman',
            'ruxsatlar' => ['korish'],
            'yaratadi'  => [],
        ],

        // ---- Hosil qabul punkti ----
        // Tumanga va bitta punktga biriktiriladi (users.punkt_id). Fermerlar va xaritani ko'radi,
        // hosil topshirish va punkt qarzini faqat o'z punkti nomidan kiritadi va o'chiradi.
        'punkt_xodimi' => [
            'nomi'      => 'Punkt xodimi (hosil qabul)',
            'daraja'    => 'tuman',
            'punkt'     => true,
            'ruxsatlar' => ['korish', 'hosil'],
            'yaratadi'  => [],
        ],
    ],

];
