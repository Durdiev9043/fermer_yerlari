<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fermerga og'zaki berilgan topshiriqlar — bajarilguncha eslatma sifatida ko'rinib turadi */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topshiriqlar', function (Blueprint $t) {
            $t->id();
            $t->foreignId('fermer_id')->constrained('fermerlar')->cascadeOnDelete();
            $t->unsignedBigInteger('tuman_id')->index();  // tuman bo'yicha cheklash uchun
            $t->text('matn');
            $t->string('beruvchi')->nullable();           // kim bergan (masalan: tuman hokimi)
            $t->date('berilgan_sana');
            $t->date('muddat')->nullable();
            $t->boolean('bajarildi')->default(false);
            $t->date('bajarilgan_sana')->nullable();
            $t->text('natija')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // kim kiritgan
            $t->timestamps();

            $t->index(['tuman_id', 'bajarildi', 'muddat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topshiriqlar');
    }
};
