<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Amallar jurnali: kim, qachon, nimani o'zgartirdi */
class Amal extends Model
{
    protected $table = 'amallar';
    public $timestamps = false;

    protected $fillable = ['user_id', 'tuman_id', 'amal', 'obyekt', 'obyekt_id', 'nomi', 'tafsilot', 'ip'];

    protected $casts = [
        'tafsilot'   => 'array',
        'created_at' => 'datetime',
    ];

    public const AMALLAR = [
        'yaratildi'       => "Qo'shildi",
        'tahrirlandi'     => 'Tahrirlandi',
        'ochirildi'       => "O'chirildi",
        'kontur_chizildi' => 'Kontur chizildi',
        'kontur_ochirildi'=> "Kontur o'chirildi",
        'import'          => 'Import',
        'bajarildi'       => 'Bajarildi',
        'qayta_ochildi'   => 'Qayta ochildi',
    ];

    public const OBYEKTLAR = [
        'YerMaydoni' => 'Kontur',
        'Fermer'     => 'Fermer',
        'User'       => 'Foydalanuvchi',
        'Tuman'      => 'Tuman',
        'Topshiriq'  => 'Topshiriq',
        'FermerReja' => 'Yillik reja',
        'Viloyat'    => 'Viloyat',
        'FermerToifa'    => 'Toifa',
        'FermerYonalish' => 'Yo\'nalish',
        'QabulPunkti'     => 'Qabul punkti',
        'PunktQarzi'      => 'Punkt qarzi',
        'HosilTopshirish' => 'Hosil topshirish',
        'KonturEkin'      => 'Kontur ekini',
        'EkinTuri'        => 'Ekin turi',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
