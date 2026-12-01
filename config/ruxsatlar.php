<?php

/*
|--------------------------------------------------------------------------
| Rollar va ruxsatlar
|--------------------------------------------------------------------------
| Har bir rol qaysi amallarni bajara olishini shu yerda o'zgartirasiz.
| Super admin hamma narsaga ruxsatli ('*'), barcha tumanlarni ko'radi.
| Qolgan rollar faqat o'z tumani ma'lumotlarini ko'radi.
|
| Ruxsatlar:
|   korish           – bosh sahifa, xarita, konturlar va fermerlar ro'yxatini ko'rish
|   fermer.tahrir    – fermer qo'shish va tahrirlash
|   maydon.tahrir    – kontur qo'shish, xaritada chizish, tahrirlash
|   ochirish         – fermer va konturlarni butunlay o'chirish
|   import           – CSV (Excel) va GeoJSON fayldan import
|   foydalanuvchilar – o'z tumani foydalanuvchilarini boshqarish
|   jurnal           – kim nima o'zgartirganini ko'rish
|   tumanlar         – tumanlar ro'yxatini boshqarish
*/

return [

    'rollar' => [
        'super_admin' => [
            'nomi'      => 'Super admin',
            'ruxsatlar' => ['*'],
        ],
        'tuman_rahbari' => [
            'nomi'      => 'Tuman rahbari',
            'ruxsatlar' => ['korish', 'fermer.tahrir', 'maydon.tahrir', 'ochirish', 'import', 'foydalanuvchilar', 'jurnal'],
        ],
        'operator' => [
            'nomi'      => 'Operator',
            'ruxsatlar' => ['korish', 'fermer.tahrir', 'maydon.tahrir', 'import'],
        ],
        'xodim' => [
            'nomi'      => 'Xodim',
            'ruxsatlar' => ['korish'],
        ],
    ],

    // Tuman rahbari o'z tumani uchun qaysi rollardagi foydalanuvchilarni yarata oladi
    'rahbar_yaratadi' => ['operator', 'xodim'],

];
