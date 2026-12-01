<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FermerController;
use App\Http\Controllers\FoydalanuvchiController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\TumanController;
use App\Http\Controllers\XaritaController;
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
    });

    // ---------- Konturlar: tahrirlash ----------
    Route::middleware('can:maydon.tahrir')->group(function () {
        Route::get('/maydonlar/yangi', [YerMaydoniController::class, 'create'])->name('maydonlar.create');
        Route::post('/maydonlar', [YerMaydoniController::class, 'store'])->name('maydonlar.store');
        Route::get('/maydonlar/{maydon}/tahrir', [YerMaydoniController::class, 'edit'])->whereNumber('maydon')->name('maydonlar.edit');
        Route::put('/maydonlar/{maydon}', [YerMaydoniController::class, 'update'])->whereNumber('maydon')->name('maydonlar.update');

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

    // ---------- Tumanlar (super admin) ----------
    Route::middleware('can:tumanlar')->group(function () {
        Route::get('/tumanlar', [TumanController::class, 'index'])->name('tumanlar.index');
        Route::post('/tumanlar', [TumanController::class, 'store'])->name('tumanlar.store');
        Route::put('/tumanlar/{tuman}', [TumanController::class, 'update'])->whereNumber('tuman')->name('tumanlar.update');
        Route::delete('/tumanlar/{tuman}', [TumanController::class, 'destroy'])->whereNumber('tuman')->name('tumanlar.destroy');
    });

    // ---------- Jurnal ----------
    Route::get('/jurnal', [JurnalController::class, 'index'])->middleware('can:jurnal')->name('jurnal');
});
