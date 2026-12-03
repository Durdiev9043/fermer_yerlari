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
            'ruxsatlar' => ['korish', 'fermer.tahrir', 'maydon.tahrir', 'ochirish', 'import', 'foydalanuvchilar', 'jurnal'],
            'yaratadi'  => ['viloyat_operatori', 'viloyat_xodimi', 'tuman_rahbari', 'operator', 'xodim'],
        ],
        'viloyat_operatori' => [
            'nomi'      => 'Viloyat operatori',
            'daraja'    => 'viloyat',
            'ruxsatlar' => ['korish', 'fermer.tahrir', 'maydon.tahrir', 'import'],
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
            'ruxsatlar' => ['korish', 'fermer.tahrir', 'toifa.belgilash', 'maydon.tahrir', 'ochirish', 'import', 'foydalanuvchilar', 'jurnal'],
            'yaratadi'  => ['operator', 'xodim'],
        ],
        'operator' => [
            'nomi'      => 'Tuman operatori',
            'daraja'    => 'tuman',
            'ruxsatlar' => ['korish', 'fermer.tahrir', 'toifa.belgilash', 'toifalar', 'maydon.tahrir', 'import'],
            'yaratadi'  => [],
        ],
        'xodim' => [
            'nomi'      => 'Tuman xodimi',
            'daraja'    => 'tuman',
            'ruxsatlar' => ['korish'],
            'yaratadi'  => [],
        ],
    ],

];
