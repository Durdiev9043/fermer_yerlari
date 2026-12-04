<?php

use App\Support\Ekin;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ekin turlari ma'lumotnomasi (super admin yuritadi) va ularning sinflari (navlari).
 * Hosil va punkt qarzi sinflarga ajratib kiritiladi; qarz hosil hisobida (tonna, narx) ham yoziladi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ekin_turlari', function (Blueprint $t) {
            $t->id();
            $t->string('nomi', 100)->unique();
            $t->string('rang', 7)->nullable();
            $t->unsignedSmallInteger('tartib')->default(100);
            $t->boolean('faol')->default(true);
            $t->timestamps();
        });

        Schema::create('ekin_sinflari', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ekin_turi_id')->constrained('ekin_turlari')->cascadeOnDelete();
            $t->string('nomi', 50);                    // I nav, 1-sinf...
            $t->decimal('narx', 15, 2)->nullable();    // so'm / tonna (taklif sifatida formaga qo'yiladi)
            $t->unsignedSmallInteger('tartib')->default(0);
            $t->timestamps();
            $t->unique(['ekin_turi_id', 'nomi']);
        });

        Schema::table('hosil_topshirish', function (Blueprint $t) {
            $t->foreignId('ekin_turi_id')->nullable()->after('sana')->constrained('ekin_turlari')->nullOnDelete();
            $t->string('sinf', 50)->nullable()->after('ekin');
            $t->index(['ekin_turi_id', 'sana']);
        });

        Schema::table('punkt_qarzlari', function (Blueprint $t) {
            $t->foreignId('ekin_turi_id')->nullable()->after('sana')->constrained('ekin_turlari')->nullOnDelete();
            $t->string('ekin', 100)->nullable()->after('ekin_turi_id');
            $t->string('sinf', 50)->nullable()->after('ekin');
            $t->decimal('miqdor', 12, 3)->nullable()->after('sinf');   // qarz hosil hisobida, tonna
            $t->decimal('narx', 15, 2)->nullable()->after('miqdor');   // so'm / tonna
        });

        Schema::table('kontur_ekinlari', function (Blueprint $t) {
            $t->foreignId('ekin_turi_id')->nullable()->after('yil')->constrained('ekin_turlari')->nullOnDelete();
        });

        // ---- Boshlang'ich ro'yxat: standart ekinlar + tizimda allaqachon ishlatilgan nomlar ----
        $sinflar = [
            'Paxta'        => ['I nav', 'II nav', 'III nav', 'IV nav', 'V nav'],
            'Bug\'doy'     => ['1-sinf', '2-sinf', '3-sinf', '4-sinf', '5-sinf'],
            'Sholi'        => ['1-sinf', '2-sinf', '3-sinf'],
            'Pilla'        => ['1-nav', '2-nav', 'Nostandart'],
        ];
        $rang = ['Paxta' => '#9ca3af', 'Bug\'doy' => '#f59e0b', 'Sholi' => '#14b8a6', 'Makkajo\'xori' => '#eab308',
                 'Arpa' => '#d97706', 'Meva' => '#dc2626', 'Uzum' => '#7c3aed', 'Sabzavot' => '#16a34a',
                 'Kartoshka' => '#92400e', 'Poliz' => '#84cc16', 'Beda' => '#15803d', 'Pilla' => '#0ea5e9'];

        $nomlar = collect(Ekin::ROYXAT);
        foreach (['kontur_ekinlari' => 'ekin', 'hosil_topshirish' => 'ekin'] as $jadval => $ustun) {
            $nomlar = $nomlar->merge(DB::table($jadval)->distinct()->pluck($ustun));
        }
        $nomlar = $nomlar->map(fn ($n) => trim((string) $n))->filter()
            ->unique(fn ($n) => Ekin::kalit($n))->values();

        $idlar = []; // kalit => id
        foreach ($nomlar as $i => $n) {
            $id = DB::table('ekin_turlari')->insertGetId([
                'nomi' => mb_substr($n, 0, 100), 'rang' => $rang[$n] ?? null, 'tartib' => ($i + 1) * 10,
                'faol' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $idlar[Ekin::kalit($n)] = $id;
            foreach ($sinflar[$n] ?? [] as $j => $s) {
                DB::table('ekin_sinflari')->insert(['ekin_turi_id' => $id, 'nomi' => $s, 'tartib' => $j + 1, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        // Mavjud yozuvlarni ma'lumotnomaga bog'lash
        foreach (['kontur_ekinlari', 'hosil_topshirish'] as $jadval) {
            foreach (DB::table($jadval)->distinct()->pluck('ekin') as $ekin) {
                if (isset($idlar[Ekin::kalit($ekin)])) {
                    DB::table($jadval)->where('ekin', $ekin)->update(['ekin_turi_id' => $idlar[Ekin::kalit($ekin)]]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('kontur_ekinlari', fn (Blueprint $t) => $t->dropConstrainedForeignId('ekin_turi_id'));
        Schema::table('punkt_qarzlari', function (Blueprint $t) {
            $t->dropConstrainedForeignId('ekin_turi_id');
            $t->dropColumn(['ekin', 'sinf', 'miqdor', 'narx']);
        });
        Schema::table('hosil_topshirish', function (Blueprint $t) {
            $t->dropForeign(['ekin_turi_id']);
            $t->dropIndex(['ekin_turi_id', 'sana']);
            $t->dropColumn(['ekin_turi_id', 'sinf']);
        });
        Schema::dropIfExists('ekin_sinflari');
        Schema::dropIfExists('ekin_turlari');
    }
};
