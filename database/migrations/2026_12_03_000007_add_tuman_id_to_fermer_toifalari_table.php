<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Toifalar tumanga bog'lanadi: har bir tuman operatori o'z tumani toifalarini yuritadi.
 * tuman_id = NULL — super admin kiritgan umumiy toifa (barcha tumanlarda ko'rinadi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fermer_toifalari', function (Blueprint $t) {
            $t->foreignId('tuman_id')->nullable()->after('id')->constrained('tumanlar')->cascadeOnDelete();
            $t->dropUnique('fermer_toifalari_nomi_unique');
            $t->unique(['tuman_id', 'nomi']);
        });
    }

    public function down(): void
    {
        Schema::table('fermer_toifalari', function (Blueprint $t) {
            $t->dropUnique(['tuman_id', 'nomi']);
            $t->dropConstrainedForeignId('tuman_id');
            $t->unique('nomi');
        });
    }
};
