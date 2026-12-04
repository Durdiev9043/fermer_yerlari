<?php

use App\Http\Controllers\Api\MobilController;
use App\Http\Controllers\HisobotController;
use App\Http\Controllers\EkinTuriController;
use App\Http\Controllers\HosilController;
use App\Http\Controllers\KonturEkinController;
use App\Http\Controllers\PunktController;
use App\Http\Controllers\TopshiriqController;
use App\Http\Controllers\XaritaController;
use App\Http\Middleware\FaolFoydalanuvchi;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Mobil ilova API (manzil: /api/v1/...)
|--------------------------------------------------------------------------
| Kirish: POST /api/v1/kirish → token. Keyingi so'rovlarda sarlavha:
|   Authorization: Bearer <token>
|   Accept: application/json
| Ruxsatlar va tuman cheklovi sayt bilan bir xil (config/ruxsatlar.php).
*/

Route::prefix('v1')->group(function () {

    Route::post('/kirish', [MobilController::class, 'kirish'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', FaolFoydalanuvchi::class])->group(function () {

        Route::get('/men', [MobilController::class, 'men']);
        Route::post('/chiqish', [MobilController::class, 'chiqish']);

        // Ko'rish
        Route::middleware('can:korish')->group(function () {
            Route::get('/tumanlar', [MobilController::class, 'tumanRoyxati']);
            Route::get('/fermerlar', [MobilController::class, 'fermerlar']);
            Route::get('/maydonlar', [XaritaController::class, 'geojson']);
            Route::get('/maydonlar/{maydon}', [MobilController::class, 'maydon'])->whereNumber('maydon');
            Route::get('/nuqta', [MobilController::class, 'nuqta']);
            Route::get('/fermerlar/{fermer}', [MobilController::class, 'fermer'])->whereNumber('fermer');
            Route::get('/topshiriqlar', [TopshiriqController::class, 'index']); // ?holat=faol|muddati_otgan|bajarilgan|hammasi
            Route::get('/ekin-turlari', [EkinTuriController::class, 'index']);
            Route::get('/punktlar', [PunktController::class, 'index']);         // ?tuman_id=
            Route::get('/hosil', [HosilController::class, 'index']);            // ?dan=&gacha=&fermer_id=&punkt_id=
            Route::get('/hisobot', HisobotController::class);                   // ?tuman_id=&yil=&dan=&gacha=
        });

        // Og'zaki topshiriqlarni yozish va bajarildi deb belgilash
        Route::middleware('can:fermer.tahrir')->group(function () {
            Route::post('/fermerlar/{fermer}/topshiriqlar', [TopshiriqController::class, 'store'])->whereNumber('fermer');
            Route::post('/topshiriqlar/{topshiriq}/holat', [TopshiriqController::class, 'holat'])->whereNumber('topshiriq');
        });

        // Hosil topshirish va punkt qarzi (operator, rahbarlar, punkt xodimi)
        Route::middleware('can:hosil')->group(function () {
            Route::post('/fermerlar/{fermer}/hosil', [HosilController::class, 'store'])->whereNumber('fermer');
            Route::post('/fermerlar/{fermer}/punkt-qarzi', [HosilController::class, 'qarzStore'])->whereNumber('fermer');
        });

        // Kontur kiritish va tahrirlash
        Route::middleware('can:maydon.tahrir')->group(function () {
            Route::get('/chizilmaganlar', [XaritaController::class, 'chizilmaganlar']);
            Route::post('/kesishish', [XaritaController::class, 'kesishish']);
            Route::post('/kontur', [XaritaController::class, 'store']);
            Route::put('/kontur/{maydon}', [XaritaController::class, 'update'])->whereNumber('maydon');
            Route::delete('/kontur/{maydon}', [XaritaController::class, 'konturOchir'])->whereNumber('maydon');
            Route::post('/maydonlar/{maydon}/ekinlar', [KonturEkinController::class, 'store'])->whereNumber('maydon');
            Route::delete('/kontur-ekinlari/{ekin}', [KonturEkinController::class, 'destroy'])->whereNumber('ekin');
        });
    });
});
