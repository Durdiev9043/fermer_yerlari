<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fermerlar', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tuman_id')->constrained('tumanlar');
            $t->string('nomi');
            $t->string('stir', 9)->unique();
            $t->string('rahbar')->nullable();
            $t->string('telefon', 20)->nullable();
            $t->text('izoh')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fermerlar');
    }
};
