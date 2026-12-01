<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('amallar', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedBigInteger('tuman_id')->nullable()->index();
            $t->string('amal', 30);
            $t->string('obyekt', 30);
            $t->unsignedBigInteger('obyekt_id')->nullable();
            $t->string('nomi')->nullable();
            $t->longText('tafsilot')->nullable(); // JSON matn
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();

            $t->index(['obyekt', 'obyekt_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amallar');
    }
};
