<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fermerlar', function (Blueprint $t) {
            $t->decimal('soliq_qarzi', 15, 2)->nullable()->after('telefon'); // so'm
            $t->date('soliq_qarzi_sana')->nullable()->after('soliq_qarzi'); // qaysi sanadagi ma'lumot
        });
    }

    public function down(): void
    {
        Schema::table('fermerlar', function (Blueprint $t) {
            $t->dropColumn(['soliq_qarzi', 'soliq_qarzi_sana']);
        });
    }
};
