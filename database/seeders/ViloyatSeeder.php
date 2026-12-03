<?php

namespace Database\Seeders;

use App\Models\Viloyat;
use Illuminate\Database\Seeder;

/** O'zbekiston viloyatlari: php artisan db:seed --class=ViloyatSeeder */
class ViloyatSeeder extends Seeder
{
    public function run(): void
    {
        $viloyatlar = [
            "Qoraqalpog'iston Respublikasi",
            'Andijon viloyati',
            'Buxoro viloyati',
            "Farg'ona viloyati",
            'Jizzax viloyati',
            'Xorazm viloyati',
            'Namangan viloyati',
            'Navoiy viloyati',
            'Qashqadaryo viloyati',
            'Samarqand viloyati',
            'Sirdaryo viloyati',
            'Surxondaryo viloyati',
            'Toshkent viloyati',
            'Toshkent shahri',
        ];

        foreach ($viloyatlar as $nomi) {
            Viloyat::firstOrCreate(['nomi' => $nomi]);
        }
    }
}
