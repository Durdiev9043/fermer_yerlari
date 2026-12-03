<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fermerning yillik rejalari va bajarilishi (masalan: 2025, Paxta, 120 tonna reja, 108 tonna bajarildi) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fermer_rejalar', function (Blueprint $t) {
            $t->id();
            $t->foreignId('fermer_id')->constrained('fermerlar')->cascadeOnDelete();
            $t->unsignedSmallInteger('yil');
            $t->string('korsatkich', 100);          // Paxta, Bug'doy, Sholi...
            $t->string('birlik', 20)->default('tonna');
            $t->decimal('reja', 14, 2);
            $t->decimal('bajarildi', 14, 2)->nullable(); // joriy yil uchun hali bo'sh bo'lishi mumkin
            $t->string('izoh')->nullable();
            $t->timestamps();

            $t->unique(['fermer_id', 'yil', 'korsatkich']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fermer_rejalar');
    }
};
