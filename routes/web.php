<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FermerController;
use App\Http\Controllers\FoydalanuvchiController;
use App\Http\Controllers\HisobotController;
use App\Http\Controllers\EkinTuriController;
use App\Http\Controllers\HosilController;
use App\Http\Controllers\PunktController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\KonturEkinController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RejaController;
use App\Http\Controllers\ToifaController;
use App\Http\Controllers\TopshiriqController;
use App\Http\Controllers\TumanController;
use App\Http\Controllers\XaritaController;
use App\Http\Controllers\YonalishController;
use App\Http\Controllers\YerMaydoniController;
use App\Http\Middleware\FaolFoydalanuvchi;
use Illuminate\Support\Facades\Route;

// ---------- Kirish ----------
Route::middleware('guest')->group(function () {
    Route::get('/kirish', [AuthController::class, 'forma'])->name('login');
    Route::post('/kirish', [AuthController::class, 'kirish'])->middleware('throttle:5,1');
});

Route::middleware(['auth', FaolFoydalanuvchi::class])->group(function () {

    Route::post('/chiqish', [AuthController::class, 'chiqish'])->name('logout');
    Route::get('/profil', [ProfilController::class, 'forma'])->name('profil');
    Route::put('/profil', [ProfilController::class, 'saqlash']);

    // ---------- Fermerlar: tahrirlash ----------
    Route::middleware('can:fermer.tahrir')->group(function () {
        Route::get('/fermerlar/yangi', [FermerController::class, 'create'])->name('fermerlar.create');
        Route::post('/fermerlar', [FermerController::class, 'store'])->name('fermerlar.store');
        Route::get('/fermerlar/{fermer}/tahrir', [FermerController::class, 'edit'])->whereNumber('fermer')->name('fermerlar.edit');
        Route::put('/fermerlar/{fermer}', [FermerController::class, 'update'])->whereNumber('fermer')->name('fermerlar.update');

        // Yillik rejalar
        Route::post('/fermerlar/{fermer}/rejalar', [RejaController::class, 'store'])->whereNumber('fermer')->name('rejalar.store');
        Route::delete('/rejalar/{reja}', [RejaController::class, 'destroy'])->whereNumber('reja')->name('rejalar.destroy');

        // Og'zaki topshiriqlar
        Route::post('/fermerlar/{fermer}/topshiriqlar', [TopshiriqController::class, 'store'])->whereNumber('fermer')->name('topshiriqlar.store');
        Route::post('/topshiriqlar/{topshiriq}/holat', [TopshiriqController::class, 'holat'])->whereNumber('topshiriq')->name('topshiriqlar.holat');
    });

    // ---------- Hosil topshirish va punkt qarzlari (operator, rahbarlar, punkt xodimi) ----------
    Route::middleware('can:hosil')->group(function () {
        Route::post('/fermerlar/{fermer}/hosil', [HosilController::class, 'store'])->whereNumber('fermer')->name('hosil.store');
        Route::delete('/hosil/{hosil}', [HosilController::class, 'destroy'])->whereNumber('hosil')->name('hosil.destroy');
        Route::post('/fermerlar/{fermer}/punkt-qarzi', [HosilController::class, 'qarzStore'])->whereNumber('fermer')->name('punkt_qarzi.store');
        Route::delete('/punkt-qarzi/{qarz}', [HosilController::class, 'qarzDestroy'])->whereNumber('qarz')->name('punkt_qarzi.destroy');
    });

    // ---------- Konturlar: tahrirlash ----------
    Route::middleware('can:maydon.tahrir')->group(function () {
        Route::get('/maydonlar/yangi', [YerMaydoniController::class, 'create'])->name('maydonlar.create');
        Route::post('/maydonlar', [YerMaydoniController::class, 'store'])->name('maydonlar.store');
        Route::get('/maydonlar/{maydon}/tahrir', [YerMaydoniController::class, 'edit'])->whereNumber('maydon')->name('maydonlar.edit');
        Route::put('/maydonlar/{maydon}', [YerMaydoniController::class, 'update'])->whereNumber('maydon')->name('maydonlar.update');

        // Konturga yil bo'yicha ekilgan ekinlar
        Route::post('/maydonlar/{maydon}/ekinlar', [KonturEkinController::class, 'store'])->whereNumber('maydon')->name('kontur_ekin.store');
        Route::delete('/kontur-ekinlari/{ekin}', [KonturEkinController::class, 'destroy'])->whereNumber('ekin')->name('kontur_ekin.destroy');

        // Xarita API
        Route::get('/api/chizilmaganlar', [XaritaController::class, 'chizilmaganlar']);
        Route::post('/api/kesishish', [XaritaController::class, 'kesishish']);
        Route::post('/api/kontur', [XaritaController::class, 'store']);
        Route::put('/api/kontur/{maydon}', [XaritaController::class, 'update'])->whereNumber('maydon');
        Route::delete('/api/kontur/{maydon}', [XaritaController::class, 'konturOchir'])->whereNumber('maydon');
    });

    // ---------- O'chirish ----------
    Route::middleware('can:ochirish')->group(function () {
        Route::delete('/fermerlar/{fermer}', [FermerController::class, 'destroy'])->whereNumber('fermer')->name('fermerlar.destroy');
        Route::delete('/maydonlar/{maydon}', [YerMaydoniController::class, 'destroy'])->whereNumber('maydon')->name('maydonlar.destroy');
        Route::delete('/topshiriqlar/{topshiriq}', [TopshiriqController::class, 'destroy'])->whereNumber('topshiriq')->name('topshiriqlar.destroy');
    });

    // ---------- Ko'rish ----------
    Route::middleware('can:korish')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/xarita', [XaritaController::class, 'sahifa'])->name('xarita');
        Route::get('/api/maydonlar', [XaritaController::class, 'geojson']);

        Route::get('/maydonlar', [YerMaydoniController::class, 'index'])->name('maydonlar.index');
        Route::get('/maydonlar/eksport', [YerMaydoniController::class, 'eksport'])->name('maydonlar.eksport');

        Route::get('/fermerlar', [FermerController::class, 'index'])->name('fermerlar.index');
        Route::get('/fermerlar/{fermer}', [FermerController::class, 'show'])->whereNumber('fermer')->name('fermerlar.show');
        Route::get('/topshiriqlar', [TopshiriqController::class, 'index'])->name('topshiriqlar.index');
        Route::get('/hosil', [HosilController::class, 'index'])->name('hosil.index');
        Route::get('/hisobotlar', HisobotController::class)->name('hisobotlar');
    });

    // ---------- Import ----------
    Route::middleware('can:import')->group(function () {
        Route::get('/import', [ImportController::class, 'sahifa'])->name('import');
        Route::get('/import/namuna', [ImportController::class, 'namuna'])->name('import.namuna');
        Route::post('/import/csv', [ImportController::class, 'csv'])->name('import.csv');
        Route::post('/import/geojson', [ImportController::class, 'geojson'])->name('import.geojson');
    });

    // ---------- Foydalanuvchilar ----------
    Route::middleware('can:foydalanuvchilar')->group(function () {
        Route::get('/foydalanuvchilar', [FoydalanuvchiController::class, 'index'])->name('foydalanuvchilar.index');
        Route::get('/foydalanuvchilar/yangi', [FoydalanuvchiController::class, 'create'])->name('foydalanuvchilar.create');
        Route::post('/foydalanuvchilar', [FoydalanuvchiController::class, 'store'])->name('foydalanuvchilar.store');
        Route::get('/foydalanuvchilar/{user}/tahrir', [FoydalanuvchiController::class, 'edit'])->whereNumber('user')->name('foydalanuvchilar.edit');
        Route::put('/foydalanuvchilar/{user}', [FoydalanuvchiController::class, 'update'])->whereNumber('user')->name('foydalanuvchilar.update');
    });

    // ---------- Hududlar: viloyatlar va tumanlar (super admin) ----------
    Route::middleware('can:tumanlar')->group(function () {
        Route::get('/hududlar', [TumanController::class, 'index'])->name('tumanlar.index');
        Route::post('/viloyatlar', [TumanController::class, 'viloyatStore'])->name('viloyatlar.store');
        Route::put('/viloyatlar/{viloyat}', [TumanController::class, 'viloyatUpdate'])->whereNumber('viloyat')->name('viloyatlar.update');
        Route::delete('/viloyatlar/{viloyat}', [TumanController::class, 'viloyatDestroy'])->whereNumber('viloyat')->name('viloyatlar.destroy');
        Route::post('/tumanlar', [TumanController::class, 'store'])->name('tumanlar.store');
        Route::put('/tumanlar/{tuman}', [TumanController::class, 'update'])->whereNumber('tuman')->name('tumanlar.update');
        Route::delete('/tumanlar/{tuman}', [TumanController::class, 'destroy'])->whereNumber('tuman')->name('tumanlar.destroy');
    });

    // ---------- Fermer toifalari (super admin) ----------
    Route::middleware('can:toifalar')->group(function () {
        Route::get('/toifalar', [ToifaController::class, 'index'])->name('toifalar.index');
        Route::post('/toifalar', [ToifaController::class, 'store'])->name('toifalar.store');
        Route::put('/toifalar/{toifa}', [ToifaController::class, 'update'])->whereNumber('toifa')->name('toifalar.update');
        Route::delete('/toifalar/{toifa}', [ToifaController::class, 'destroy'])->whereNumber('toifa')->name('toifalar.destroy');
    });

    // ---------- Fermer yo'nalishlari (super admin) ----------
    // ---------- Ekin turlari va sinflari (super admin) ----------
    Route::middleware('can:ekin_turlari')->group(function () {
        Route::get('/ekin-turlari', [EkinTuriController::class, 'index'])->name('ekin_turlari.index');
        Route::post('/ekin-turlari', [EkinTuriController::class, 'store'])->name('ekin_turlari.store');
        Route::put('/ekin-turlari/{ekin}', [EkinTuriController::class, 'update'])->whereNumber('ekin')->name('ekin_turlari.update');
        Route::delete('/ekin-turlari/{ekin}', [EkinTuriController::class, 'destroy'])->whereNumber('ekin')->name('ekin_turlari.destroy');
    });

    Route::middleware('can:yonalishlar')->group(function () {
        Route::get('/yonalishlar', [YonalishController::class, 'index'])->name('yonalishlar.index');
        Route::post('/yonalishlar', [YonalishController::class, 'store'])->name('yonalishlar.store');
        Route::put('/yonalishlar/{yonalish}', [YonalishController::class, 'update'])->whereNumber('yonalish')->name('yonalishlar.update');
        Route::delete('/yonalishlar/{yonalish}', [YonalishController::class, 'destroy'])->whereNumber('yonalish')->name('yonalishlar.destroy');
    });

    // ---------- Hosil qabul punktlari (tuman operatori, super admin) ----------
    Route::middleware('can:punktlar')->group(function () {
        Route::get('/punktlar', [PunktController::class, 'index'])->name('punktlar.index');
        Route::post('/punktlar', [PunktController::class, 'store'])->name('punktlar.store');
        Route::put('/punktlar/{punkt}', [PunktController::class, 'update'])->whereNumber('punkt')->name('punktlar.update');
        Route::delete('/punktlar/{punkt}', [PunktController::class, 'destroy'])->whereNumber('punkt')->name('punktlar.destroy');
    });

    // ---------- Jurnal ----------
    Route::get('/jurnal', [JurnalController::class, 'index'])->middleware('can:jurnal')->name('jurnal');
});
