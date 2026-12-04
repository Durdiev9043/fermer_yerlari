<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1) Konturga har yili nima ekilgani (bir yilda bir nechta ekin bo'lishi mumkin: bug'doy + takroriy ekin).
 * 2) Punkt xodimi roli uchun users.punkt_id.
 * 3) fermer_rejalar.hosildan — "bajarildi" topshirilgan hosil / ekin maydonidan avtomatik hisoblanganmi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kontur_ekinlari', function (Blueprint $t) {
            $t->id();
            $t->foreignId('yer_maydoni_id')->constrained('yer_maydonlari')->cascadeOnDelete();
            $t->foreignId('tuman_id')->constrained('tumanlar');
            $t->foreignId('fermer_id')->nullable()->constrained('fermerlar')->nullOnDelete(); // o'sha yili ekkan fermer
            $t->unsignedSmallInteger('yil');
            $t->string('ekin', 100);
            $t->string('navi', 100)->nullable();
            $t->decimal('maydon_ga', 12, 4)->nullable();   // bo'sh bo'lsa — butun kontur maydoni
            $t->date('ekilgan_sana')->nullable();
            $t->string('izoh', 255)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();

            $t->index(['yer_maydoni_id', 'yil']);
            $t->index(['yil', 'ekin']);
            $t->index(['fermer_id', 'yil']);
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('punkt_id')->nullable()->after('tuman_id')->constrained('qabul_punktlari')->nullOnDelete();
        });

        Schema::table('fermer_rejalar', function (Blueprint $t) {
            $t->boolean('hosildan')->default(false)->after('bajarildi');
        });

        // Mavjud konturlardagi "ekin turi" — joriy yil ekini sifatida ko'chiriladi
        $yil = (int) date('Y');
        DB::table('yer_maydonlari')->whereNotNull('ekin_turi')->where('ekin_turi', '!=', '')
            ->orderBy('id')->select('id', 'tuman_id', 'fermer_id', 'ekin_turi')
            ->chunk(500, function ($qatorlar) use ($yil) {
                DB::table('kontur_ekinlari')->insert($qatorlar->map(fn ($m) => [
                    'yer_maydoni_id' => $m->id,
                    'tuman_id'       => $m->tuman_id,
                    'fermer_id'      => $m->fermer_id,
                    'yil'            => $yil,
                    'ekin'           => $m->ekin_turi,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ])->all());
            });
    }

    public function down(): void
    {
        Schema::table('fermer_rejalar', fn (Blueprint $t) => $t->dropColumn('hosildan'));
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('punkt_id');
        });
        Schema::dropIfExists('kontur_ekinlari');
    }
};
