<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('viloyatlar', function (Blueprint $t) {
            $t->id();
            $t->string('nomi', 191)->unique();
            $t->timestamps();
        });

        Schema::table('tumanlar', function (Blueprint $t) {
            $t->foreignId('viloyat_id')->nullable()->after('id')->constrained('viloyatlar')->nullOnDelete();
            // Turli viloyatlarda bir xil nomli tuman bo'lishi mumkin
            $t->dropUnique('tumanlar_nomi_unique');
            $t->unique(['viloyat_id', 'nomi']);
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('viloyat_id')->nullable()->after('rol')->constrained('viloyatlar')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('viloyat_id');
        });
        Schema::table('tumanlar', function (Blueprint $t) {
            $t->dropUnique(['viloyat_id', 'nomi']);
            $t->dropConstrainedForeignId('viloyat_id');
            $t->unique('nomi');
        });
        Schema::dropIfExists('viloyatlar');
    }
};
