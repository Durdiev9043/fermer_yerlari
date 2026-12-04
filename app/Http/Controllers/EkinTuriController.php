<?php

namespace App\Http\Controllers;

use App\Models\EkinTuri;
use App\Models\FermerReja;
use App\Models\KonturEkin;
use App\Support\Ekin;
use App\Support\Jurnal;
use App\Support\KonturEkinXizmati;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Ekin turlari va sinflari ma'lumotnomasi — faqat super admin yuritadi, qolganlar tanlaydi */
class EkinTuriController extends Controller
{
    /** Web: boshqaruv sahifasi. API: faol ekinlar ro'yxati (sinflari bilan) */
    public function index(Request $r)
    {
        if ($r->expectsJson()) {
            return response()->json(EkinTuri::royxat()->map->toApi()->values());
        }

        $ekinlar = EkinTuri::with('sinflar')->orderByDesc('faol')->orderBy('tartib')->orderBy('nomi')->get();
        $ishlatilgan = $this->ishlatilishi();

        return view('ekin_turlari.index', compact('ekinlar', 'ishlatilgan'));
    }

    public function store(Request $r)
    {
        $d = $this->tekshir($r);
        $e = DB::transaction(function () use ($d) {
            $e = EkinTuri::create($d['ekin']);
            $this->sinflarniSaqla($e, $d['sinflar']);

            return $e;
        });
        Jurnal::yoz('yaratildi', $e, ['sinflar' => count($d['sinflar'])]);

        return back()->with('xabar', "Ekin turi qo'shildi: {$e->nomi}");
    }

    public function update(Request $r, EkinTuri $ekin)
    {
        $d = $this->tekshir($r, $ekin->id);
        $eski = $ekin->getOriginal();
        $eskiNom = $ekin->nomi;

        DB::transaction(function () use ($ekin, $d, $eskiNom) {
            $ekin->update($d['ekin']);
            $this->sinflarniSaqla($ekin, $d['sinflar']);

            // Nom o'zgarsa — barcha yozuvlarda ham yangilanadi
            if ($eskiNom !== $ekin->nomi) {
                foreach (['kontur_ekinlari', 'hosil_topshirish', 'punkt_qarzlari'] as $jadval) {
                    DB::table($jadval)->where('ekin_turi_id', $ekin->id)->update(['ekin' => $ekin->nomi]);
                }
                FermerReja::all(['id', 'korsatkich'])->filter(fn ($rj) => Ekin::teng($rj->korsatkich, $eskiNom))
                    ->each(fn ($rj) => $rj->forceFill(['korsatkich' => $ekin->nomi])->save());
                KonturEkin::where('ekin_turi_id', $ekin->id)->where('yil', now()->year)->pluck('yer_maydoni_id')->unique()
                    ->each(fn ($id) => KonturEkinXizmati::ekinTuriniYangila($id));
            }
        });
        Jurnal::ozgarish($ekin, $eski);
        EkinTuri::keshniTozala();

        return back()->with('xabar', "Saqlandi: {$ekin->nomi}");
    }

    /** Ishlatilgan ekin o'chirilmaydi — faolsizlantiriladi (ro'yxatda tanlab bo'lmaydi, eski yozuvlar saqlanadi) */
    public function destroy(EkinTuri $ekin)
    {
        if (($this->ishlatilishi()[$ekin->id] ?? 0) > 0) {
            $ekin->update(['faol' => false]);
            Jurnal::yoz('tahrirlandi', $ekin, ['faol' => false]);

            return back()->with('xabar', "{$ekin->nomi} yozuvlarda ishlatilgan — o'chirilmadi, faolsizlantirildi.");
        }
        Jurnal::yoz('ochirildi', $ekin);
        $ekin->delete();

        return back()->with('xabar', "Ekin turi o'chirildi");
    }

    // ------------------------------------------------------------------

    private function tekshir(Request $r, ?int $id = null): array
    {
        $d = $r->validate([
            'nomi'    => ['required', 'string', 'max:100', Rule::unique('ekin_turlari', 'nomi')->ignore($id)],
            'rang'    => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tartib'  => 'nullable|integer|min:0|max:9999',
            'faol'    => 'nullable|boolean',
            'sinflar' => 'nullable|string|max:2000',
        ], ['rang.regex' => 'Rang #RRGGBB ko\'rinishida bo\'lsin.'], ['nomi' => 'Ekin nomi', 'sinflar' => 'Sinflar']);

        $nom = trim($d['nomi']);
        $takror = EkinTuri::where('id', '!=', $id ?? 0)->get(['nomi'])->first(fn ($e) => Ekin::teng($e->nomi, $nom));
        if ($takror) {
            throw ValidationException::withMessages(['nomi' => "\"{$takror->nomi}\" allaqachon bor."]);
        }

        // Sinflar: har qatorda "nomi" yoki "nomi ; narx"
        $sinflar = [];
        foreach (preg_split('/\R/u', (string) ($d['sinflar'] ?? '')) as $i => $q) {
            if (trim($q) === '') {
                continue;
            }
            [$snom, $narx] = array_pad(array_map('trim', explode(';', $q, 2)), 2, '');
            $narx = str_replace([' ', ','], ['', '.'], $narx);
            if ($snom === '' || mb_strlen($snom) > 50 || ($narx !== '' && ! is_numeric($narx))) {
                throw ValidationException::withMessages(['sinflar' => "Sinflar, " . ($i + 1) . "-qator noto'g'ri: «{$q}». Namuna: I nav ; 9500000"]);
            }
            $sinflar[mb_strtolower($snom)] = ['nomi' => $snom, 'narx' => $narx === '' ? null : (float) $narx];
        }

        return [
            'ekin' => [
                'nomi'   => $nom,
                'rang'   => $d['rang'] ?? null,
                'tartib' => $d['tartib'] ?? 100,
                'faol'   => $r->boolean('faol', $id === null),
            ],
            'sinflar' => array_values($sinflar),
        ];
    }

    private function sinflarniSaqla(EkinTuri $e, array $sinflar): void
    {
        $e->sinflar()->whereNotIn('nomi', array_column($sinflar, 'nomi'))->delete();
        foreach ($sinflar as $i => $s) {
            $e->sinflar()->updateOrCreate(['nomi' => $s['nomi']], ['narx' => $s['narx'], 'tartib' => $i + 1]);
        }
        EkinTuri::keshniTozala();
    }

    /** ekin_turi_id => nechta yozuvda ishlatilgan */
    private function ishlatilishi(): array
    {
        $son = [];
        foreach (['kontur_ekinlari', 'hosil_topshirish', 'punkt_qarzlari'] as $jadval) {
            foreach (DB::table($jadval)->whereNotNull('ekin_turi_id')->groupBy('ekin_turi_id')
                         ->selectRaw('ekin_turi_id, COUNT(*) AS n')->pluck('n', 'ekin_turi_id') as $id => $n) {
                $son[$id] = ($son[$id] ?? 0) + $n;
            }
        }

        return $son;
    }
}
