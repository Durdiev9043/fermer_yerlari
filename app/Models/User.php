<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    public const SUPER = 'super_admin';

    /** Tizimdagi barcha ruxsat nomlari (config/ruxsatlar.php bilan mos) */
    public const RUXSATLAR = [
        'korish', 'fermer.tahrir', 'maydon.tahrir', 'ochirish',
        'import', 'foydalanuvchilar', 'jurnal', 'tumanlar', 'toifalar', 'yonalishlar', 'toifa.belgilash', 'punktlar', 'hosil', 'ekin_turlari',
    ];

    protected $fillable = [
        'name', 'login', 'email', 'telefon', 'rol', 'viloyat_id', 'tuman_id', 'punkt_id', 'faol', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'faol'          => 'boolean',
        'oxirgi_kirish' => 'datetime',
        'password'      => 'hashed',
    ];

    /** So'rov davomida ruxsatli tumanlar ro'yxatini qayta hisoblamaslik uchun */
    private ?array $tumanIdlarKesh = null;

    public function viloyat(): BelongsTo
    {
        return $this->belongsTo(Viloyat::class);
    }

    public function tuman(): BelongsTo
    {
        return $this->belongsTo(Tuman::class);
    }

    public function punkt(): BelongsTo
    {
        return $this->belongsTo(QabulPunkti::class, 'punkt_id');
    }

    /** Rol punktga biriktiriladimi (punkt xodimi) */
    public static function punktRolimi(?string $rol): bool
    {
        return (bool) config("ruxsatlar.rollar.{$rol}.punkt", false);
    }

    /** Faqat o'z punkti bilan ishlaydimi. null — cheklov yo'q */
    public function punktCheklovi(): ?int
    {
        return self::punktRolimi($this->rol) ? (int) $this->punkt_id : null;
    }

    // ---------- Rollar ----------

    /** ['super_admin' => 'Super admin', ...] */
    public static function rollar(): array
    {
        return collect(config('ruxsatlar.rollar'))->map(fn ($r) => $r['nomi'])->all();
    }

    /** Berilgan darajadagi rollar: rolDarajasi('tuman') → ['tuman_rahbari', 'operator', 'xodim'] */
    public static function darajaRollari(string $daraja): array
    {
        return collect(config('ruxsatlar.rollar'))->filter(fn ($r) => ($r['daraja'] ?? 'tuman') === $daraja)->keys()->all();
    }

    public static function rolDarajasi(?string $rol): string
    {
        return config("ruxsatlar.rollar.{$rol}.daraja", 'tuman');
    }

    public function rolNomi(): string
    {
        return config("ruxsatlar.rollar.{$this->rol}.nomi", $this->rol);
    }

    /** respublika | viloyat | tuman */
    public function daraja(): string
    {
        return self::rolDarajasi($this->rol);
    }

    public function superAdminmi(): bool
    {
        return $this->rol === self::SUPER;
    }

    /** Bir nechta tumanni ko'radimi (super admin yoki viloyat roli) */
    public function kopTumanlimi(): bool
    {
        return $this->daraja() !== 'tuman';
    }

    public function ruxsatBor(string $ruxsat): bool
    {
        $r = config("ruxsatlar.rollar.{$this->rol}.ruxsatlar", []);

        return in_array('*', $r, true) || in_array($ruxsat, $r, true);
    }

    /** Shu foydalanuvchi qaysi rollardagi foydalanuvchilarni yarata oladi */
    public function yaratadiganRollar(): array
    {
        $r = config("ruxsatlar.rollar.{$this->rol}.yaratadi", []);

        return in_array('*', $r, true) ? array_keys(config('ruxsatlar.rollar')) : $r;
    }

    // ---------- Hudud cheklovi ----------

    /**
     * Foydalanuvchi ko'ra oladigan tumanlar ID'lari.
     * null — cheklov yo'q (super admin), [] — hech qaysi (masalan, viloyat/tuman biriktirilmagan).
     */
    public function ruxsatliTumanIdlar(): ?array
    {
        return match ($this->daraja()) {
            'respublika' => null,
            'viloyat'    => $this->tumanIdlarKesh ??= ($this->viloyat_id
                ? Tuman::where('viloyat_id', $this->viloyat_id)->pluck('id')->map(fn ($i) => (int) $i)->all()
                : []),
            default      => $this->tuman_id ? [(int) $this->tuman_id] : [],
        };
    }

    /** Foydalanuvchi shu tuman ma'lumotlari bilan ishlay oladimi */
    public function tumanRuxsati(?int $tumanId): bool
    {
        $ids = $this->ruxsatliTumanIdlar();

        return $ids === null || ($tumanId !== null && in_array((int) $tumanId, $ids, true));
    }

    /** Ekranda ko'rsatish uchun hudud nomi */
    public function hududNomi(): string
    {
        return match ($this->daraja()) {
            'respublika' => 'Respublika',
            'viloyat'    => $this->viloyat?->nomi ?? 'Viloyat biriktirilmagan',
            default      => ($this->tuman?->nomi ?? 'Tuman biriktirilmagan')
                . ($this->punktCheklovi() !== null ? ' · ' . ($this->punkt?->nomi ?? 'punkt biriktirilmagan') : ''),
        };
    }

    /** $u boshqara oladigan (ko'ra oladigan) foydalanuvchilar */
    public function scopeBoshqaruvda(Builder $q, User $u): Builder
    {
        return match ($u->daraja()) {
            'respublika' => $q,
            'viloyat'    => $q->where('rol', '!=', self::SUPER)->where(fn ($w) => $w
                ->where('viloyat_id', $u->viloyat_id)
                ->orWhereIn('tuman_id', $u->ruxsatliTumanIdlar())),
            default      => $q->where('tuman_id', $u->tuman_id)->whereIn('rol', self::darajaRollari('tuman')),
        };
    }
}
