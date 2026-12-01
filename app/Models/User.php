<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    public const SUPER    = 'super_admin';
    public const RAHBAR   = 'tuman_rahbari';
    public const OPERATOR = 'operator';
    public const XODIM    = 'xodim';

    /** Tizimdagi barcha ruxsat nomlari (config/ruxsatlar.php bilan mos) */
    public const RUXSATLAR = [
        'korish', 'fermer.tahrir', 'maydon.tahrir', 'ochirish',
        'import', 'foydalanuvchilar', 'jurnal', 'tumanlar',
    ];

    protected $fillable = [
        'name', 'login', 'email', 'telefon', 'rol', 'tuman_id', 'faol', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'faol'          => 'boolean',
        'oxirgi_kirish' => 'datetime',
        'password'      => 'hashed',
    ];

    public function tuman(): BelongsTo
    {
        return $this->belongsTo(Tuman::class);
    }

    /** ['super_admin' => 'Super admin', ...] */
    public static function rollar(): array
    {
        return collect(config('ruxsatlar.rollar'))->map(fn ($r) => $r['nomi'])->all();
    }

    public function rolNomi(): string
    {
        return config("ruxsatlar.rollar.{$this->rol}.nomi", $this->rol);
    }

    public function superAdminmi(): bool
    {
        return $this->rol === self::SUPER;
    }

    public function ruxsatBor(string $ruxsat): bool
    {
        $r = config("ruxsatlar.rollar.{$this->rol}.ruxsatlar", []);

        return in_array('*', $r, true) || in_array($ruxsat, $r, true);
    }

    /** Foydalanuvchi shu tuman ma'lumotlari bilan ishlay oladimi */
    public function tumanRuxsati(?int $tumanId): bool
    {
        if ($this->superAdminmi()) {
            return true;
        }

        return $tumanId !== null && (int) $tumanId === (int) $this->tuman_id;
    }
}
