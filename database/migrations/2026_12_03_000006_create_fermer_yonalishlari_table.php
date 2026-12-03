<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fermer yo'nalishlari (paxtachilik, g'allachilik, bog'dorchilik...) — fermerda bir nechta bo'lishi mumkin */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fermer_yonalishlari', function (Blueprint $t) {
            $t->id();
            $t->string('nomi', 191)->unique();
            $t->unsignedSmallInteger('tartib')->default(0);
            $t->string('izoh')->nullable();
            $t->timestamps();
        });

        Schema::create('fermer_yonalish', function (Blueprint $t) {
            $t->foreignId('fermer_id')->constrained('fermerlar')->cascadeOnDelete();
            $t->foreignId('yonalish_id')->constrained('fermer_yonalishlari')->cascadeOnDelete();
            $t->primary(['fermer_id', 'yonalish_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fermer_yonalish');
        Schema::dropIfExists('fermer_yonalishlari');
    }
};
