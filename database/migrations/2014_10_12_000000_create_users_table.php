<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('login', 50)->unique();
            $t->string('email')->nullable();
            $t->string('telefon', 20)->nullable();
            $t->string('rol', 20)->default('xodim');      // super_admin | tuman_rahbari | operator | xodim
            $t->unsignedBigInteger('tuman_id')->nullable()->index(); // FK tumanlar migratsiyasida qo'shiladi
            $t->boolean('faol')->default(true);
            $t->timestamp('oxirgi_kirish')->nullable();
            $t->string('password');
            $t->rememberToken();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
