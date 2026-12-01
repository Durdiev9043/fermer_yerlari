<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('egalik_tarixi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('yer_maydoni_id')->constrained('yer_maydonlari')->cascadeOnDelete();
            $t->foreignId('fermer_id')->nullable()->constrained('fermerlar')->nullOnDelete();
            $t->date('dan');
            $t->date('gacha')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('egalik_tarixi');
    }
};
