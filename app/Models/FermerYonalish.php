<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Fermer yo'nalishi (faqat super admin kiritadi) */
class FermerYonalish extends Model
{
    protected $table = 'fermer_yonalishlari';
    protected $fillable = ['nomi', 'tartib', 'izoh'];
    protected $casts = ['tartib' => 'integer'];

    public function fermerlar(): BelongsToMany
    {
        return $this->belongsToMany(Fermer::class, 'fermer_yonalish', 'yonalish_id', 'fermer_id');
    }
}
