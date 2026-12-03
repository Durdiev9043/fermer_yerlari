<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Fermer toifasi. Tuman operatori o'z tumani uchun kiritadi.
 * tuman_id = NULL — super admin kiritgan umumiy toifa (barcha tumanlarda).
 */
class FermerToifa extends Model
{
    protected $table = 'fermer_toifalari';
    protected $fillable = ['tuman_id', 'nomi', 'rang', 'tartib', 'izoh'];
    protected $casts = ['tartib' => 'integer'];

    public function tuman(): BelongsTo
    {
        return $this->belongsTo(Tuman::class);
    }

    /** Foydalanuvchiga ko'rinadigan toifalar: o'z tumanlari + umumiy */
    public function scopeRuxsatli(Builder $q, ?User $u = null): Builder
    {
        $u ??= auth()->user();
        $ids = $u?->ruxsatliTumanIdlar();
        if ($u && $ids !== null) {
            $q->where(fn ($w) => $w->whereIn('fermer_toifalari.tuman_id', $ids)->orWhereNull('fermer_toifalari.tuman_id'));
        }

        return $q;
    }

    /** Shu tumandagi fermer uchun tanlash mumkin bo'lgan toifalar */
    public function scopeTumanUchun(Builder $q, ?int $tumanId): Builder
    {
        return $q->where(fn ($w) => $w->where('tuman_id', $tumanId)->orWhereNull('tuman_id'));
    }

    public function fermerlar(): HasMany
    {
        return $this->hasMany(Fermer::class, 'toifa_id');
    }

    /** Rang fonida o'qiladigan matn rangi (oq yoki qora) */
    public function matnRangi(): string
    {
        $hex = ltrim($this->rang ?: '#6c757d', '#');
        if (strlen($hex) !== 6) {
            return '#fff';
        }
        [$r, $g, $b] = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];

        return ($r * 299 + $g * 587 + $b * 114) / 1000 > 150 ? '#000' : '#fff';
    }
}
