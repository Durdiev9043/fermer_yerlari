<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fermer_toifalari', function (Blueprint $t) {
            $t->id();
            $t->string('nomi', 191)->unique();
            $t->string('rang', 7)->default('#6c757d'); // belgi rangi
            $t->unsignedSmallInteger('tartib')->default(0);
            $t->string('izoh')->nullable();
            $t->timestamps();
        });

        Schema::table('fermerlar', function (Blueprint $t) {
            $t->foreignId('toifa_id')->nullable()->after('tuman_id')->constrained('fermer_toifalari')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fermerlar', function (Blueprint $t) {
            $t->dropConstrainedForeignId('toifa_id');
        });
        Schema::dropIfExists('fermer_toifalari');
    }
};
