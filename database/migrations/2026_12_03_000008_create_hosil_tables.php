<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hosil yig'ish mavsumi:
 *  - qabul_punktlari  — hosil topshiriladigan punktlar (tumanga tegishli)
 *  - punkt_qarzlari   — fermerning punktdan olgan qarzi (avans, o'g'it, yoqilg'i...)
 *  - hosil_topshirish — kunlik topshirilgan hosil: pullik yoki qarz uzish uchun
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qabul_punktlari', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tuman_id')->constrained('tumanlar')->cascadeOnDelete();
            $t->string('nomi', 191);
            $t->string('turi', 100)->nullable();     // paxta tozalash zavodi, g'alla qabul punkti, klaster...
            $t->string('manzil')->nullable();
            $t->string('telefon', 20)->nullable();
            $t->timestamps();
            $t->unique(['tuman_id', 'nomi']);
        });

        Schema::create('punkt_qarzlari', function (Blueprint $t) {
            $t->id();
            $t->foreignId('fermer_id')->constrained('fermerlar')->cascadeOnDelete();
            $t->foreignId('punkt_id')->constrained('qabul_punktlari')->cascadeOnDelete();
            $t->unsignedBigInteger('tuman_id')->index();
            $t->date('sana');
            $t->decimal('summa', 15, 2);              // so'm
            $t->string('izoh')->nullable();          // avans, o'g'it, yoqilg'i...
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['fermer_id', 'punkt_id']);
        });

        Schema::create('hosil_topshirish', function (Blueprint $t) {
            $t->id();
            $t->foreignId('fermer_id')->constrained('fermerlar')->cascadeOnDelete();
            $t->foreignId('punkt_id')->constrained('qabul_punktlari')->cascadeOnDelete();
            $t->unsignedBigInteger('tuman_id');
            $t->date('sana');
            $t->string('ekin', 100);                 // Paxta, Bug'doy... (yillik reja ko'rsatkichi bilan bir xil)
            $t->decimal('miqdor', 12, 3);            // tonna
            $t->decimal('narx', 14, 2)->nullable();  // so'm / tonna
            $t->decimal('summa', 15, 2)->nullable(); // so'm
            $t->string('turi', 20)->default('pullik'); // pullik | qarz_uzish
            $t->string('izoh')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();

            $t->index(['tuman_id', 'sana']);
            $t->index(['fermer_id', 'sana']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hosil_topshirish');
        Schema::dropIfExists('punkt_qarzlari');
        Schema::dropIfExists('qabul_punktlari');
    }
};
