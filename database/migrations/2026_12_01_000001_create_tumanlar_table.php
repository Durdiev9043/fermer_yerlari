<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tumanlar', function (Blueprint $t) {
            $t->id();
            $t->string('nomi', 191)->unique();
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreign('tuman_id')->references('id')->on('tumanlar')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropForeign(['tuman_id']);
        });
        Schema::dropIfExists('tumanlar');
    }
};
