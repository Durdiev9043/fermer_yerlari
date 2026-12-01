<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yer_maydonlari', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tuman_id')->constrained('tumanlar');
            $t->string('kontur_raqami', 50);
            $t->string('massiv')->nullable();
            $t->foreignId('fermer_id')->nullable()->constrained('fermerlar')->nullOnDelete();
            $t->string('ekin_turi', 50)->nullable();
            $t->decimal('hujjat_maydon_ga', 12, 4)->nullable(); // hujjat (kadastr) bo'yicha
            $t->decimal('maydon_ga', 12, 4)->nullable();        // xaritadagi kontur bo'yicha (avtomatik)
            $t->date('ijara_boshi')->nullable();
            $t->date('ijara_oxiri')->nullable();
            $t->text('izoh')->nullable();

            // Chegara (bo'sh bo'lishi mumkin: kontur raqami oldin kiritiladi, keyin chiziladi)
            $t->longText('geojson')->nullable();          // xarita uchun (GeoJSON, WGS84)
            $t->decimal('min_lng', 11, 8)->nullable();    // chegaralovchi to'rtburchak —
            $t->decimal('min_lat', 10, 8)->nullable();    // kesishishlarni tez qidirish uchun
            $t->decimal('max_lng', 11, 8)->nullable();
            $t->decimal('max_lat', 10, 8)->nullable();
            $t->timestamps();

            $t->unique(['tuman_id', 'kontur_raqami']);
            $t->index('fermer_id');
            $t->index(['min_lng', 'max_lng']);
            $t->index(['min_lat', 'max_lat']);
        });

        // MySQL geometriya ustuni (x = uzunlik, y = kenglik) — kesishishlarni tekshirish uchun
        DB::statement('ALTER TABLE yer_maydonlari ADD COLUMN chegara GEOMETRY NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('yer_maydonlari');
    }
};
