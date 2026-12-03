<?php

namespace Database\Seeders;

use App\Models\Tuman;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Viloyatingiz tumanlarini shu ro'yxatga yozing va `php artisan db:seed` qiling.
     * Tumanlarni keyin tizimning "Tumanlar" sahifasidan ham qo'shish mumkin (super admin).
     */
    public function run(): void
    {
        $this->call(ViloyatSeeder::class);

        $tumanlar = [
            // 'Bekobod tumani',
            // "Bo'stonliq tumani",
            // 'Qibray tumani',
        ];

        foreach ($tumanlar as $nomi) {
            Tuman::firstOrCreate(['nomi' => $nomi]);
        }
    }
}
