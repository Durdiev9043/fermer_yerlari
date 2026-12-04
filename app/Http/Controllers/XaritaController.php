<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GeometriyaBilan;
use App\Models\Fermer;
use App\Models\YerMaydoni;
use App\Support\Geo;
use App\Support\Jurnal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class XaritaController extends Controller
{
    use GeometriyaBilan;

    public function sahifa(Request $r)
    {
        // ?maydon=ID — shu konturga yaqinlashish; ?chizish=ID — chizilmagan konturni chizishni boshlash
        $fokus = $r->filled('maydon')
            ? YerMaydoni::ruxsatli()->whereKey($r->integer('maydon'))->value('id')
            : null;

        $chizish = $r->filled('chizish')
            ? YerMaydoni::ruxsatli()->yengil()->whereKey($r->integer('chizish'))->whereNull('chegara')->first()
            : null;

        return view('xarita', [
            'tumanlar'  => $this->tumanlar(),
            'fermerlar' => Fermer::ruxsatli()->orderBy('nomi')->get(['id', 'nomi', 'stir', 'tuman_id']),
            'fokus'     => $fokus,
            'chizish'   => $chizish ? self::xossalar($chizish) : null,
        ]);
    }

    /** Xarita uchun GeoJSON (faqat chizilgan konturlar) */
    public function geojson(Request $r): JsonResponse
    {
        $q = YerMaydoni::ruxsatli()->yengil()->addSelect('yer_maydonlari.geojson')->whereNotNull('chegara')
            ->with(YerMaydoni::fermerBilan())
            ->when($r->filled('tuman_id'), fn ($q) => $q->where('yer_maydonlari.tuman_id', $r->integer('tuman_id')))
            ->when($r->filled('fermer_id'), fn ($q) => $q->where('fermer_id', $r->integer('fermer_id')))
            ->when($r->filled('ekin_turi'), fn ($q) => $q->where('ekin_turi', 'like', $r->ekin_turi))
            ->when($r->filled('q'), fn ($q) => $q->where('kontur_raqami', 'like', $r->q . '%'));

        // ?bbox=minLng,minLat,maxLng,maxLat — faqat ko'rinib turgan hudud (mobil ilova uchun)
        $b = array_map('floatval', explode(',', (string) $r->input('bbox')));
        if ($r->filled('bbox') && count($b) === 4) {
            $q->where('max_lng', '>=', $b[0])->where('min_lng', '<=', $b[2])
              ->where('max_lat', '>=', $b[1])->where('min_lat', '<=', $b[3]);
        }

        $features = [];
        foreach ($q->get() as $m) {
            $features[] = [
                'type'       => 'Feature',
                'geometry'   => json_decode($m->geojson),
                'properties' => self::xossalar($m),
            ];
        }

        return response()->json(['type' => 'FeatureCollection', 'features' => $features]);
    }

    /** Tumandagi hali chizilmagan konturlar (forma uchun ro'yxat) */
    public function chizilmaganlar(Request $r): JsonResponse
    {
        $r->validate(['tuman_id' => 'required|integer']);
        $this->tumanTekshir($r->integer('tuman_id'));

        $royxat = YerMaydoni::yengil()->with(YerMaydoni::fermerBilan())
            ->where('yer_maydonlari.tuman_id', $r->integer('tuman_id'))
            ->whereNull('chegara')
            ->orderBy('kontur_raqami')
            ->get()
            ->map(fn ($m) => self::xossalar($m));

        return response()->json($royxat);
    }

    /** Yangi chizilgan kontur: ro'yxatda bor bo'lsa — unga biriktiriladi, yo'q bo'lsa — yangi yozuv */
    public function store(Request $r): JsonResponse
    {
        $this->tumanniMajburla($r);
        $tumanId = $r->integer('tuman_id');
        $this->tumanTekshir($tumanId);

        $mavjud = YerMaydoni::where('tuman_id', $tumanId)
            ->where('kontur_raqami', (string) $r->input('kontur_raqami'))
            ->first();

        if ($mavjud && $mavjud->chizilganmi()) {
            throw ValidationException::withMessages([
                'kontur_raqami' => 'Bu kontur xaritada allaqachon chizilgan. Uni xaritada topib, tahrirlang.',
            ]);
        }

        $data = $r->validate(YerMaydoni::qoidalar($tumanId, $mavjud?->id), YerMaydoni::$xabarlar);
        $geo = $this->geometriya($r);

        if ($javob = $this->kesishmaTekshir($r, $geo, $mavjud?->id)) {
            return $javob;
        }

        $m = DB::transaction(function () use ($mavjud, $data, $geo) {
            $m = $mavjud ?? new YerMaydoni();
            $eskiFermer = $m->fermer_id;
            $m->fill($data);
            $m->chegaraniOrnat($geo);
            $m->save();
            $m->tarixniYangila($eskiFermer);

            return $m;
        });

        Jurnal::yoz($mavjud ? 'kontur_chizildi' : 'yaratildi', $m);

        return response()->json(['ok' => true, 'id' => $m->id], 201);
    }

    /** Chizilgan konturni tahrirlash (chegara va/yoki ma'lumotlar) */
    public function update(Request $r, YerMaydoni $maydon): JsonResponse
    {
        $this->tumanTekshir($maydon->tuman_id);
        $this->tumanniMajburla($r);
        $tumanId = $r->integer('tuman_id');
        $this->tumanTekshir($tumanId);

        $data = $r->validate(YerMaydoni::qoidalar($tumanId, $maydon->id), YerMaydoni::$xabarlar);
        $geo = $r->has('geometriya') ? $this->geometriya($r) : null;

        if ($geo && ($javob = $this->kesishmaTekshir($r, $geo, $maydon->id))) {
            return $javob;
        }

        DB::transaction(function () use ($maydon, $data, $geo) {
            $eski = $maydon->getOriginal();
            $maydon->fill($data);
            if ($geo) {
                $maydon->chegaraniOrnat($geo);
            }
            $maydon->save();
            $maydon->tarixniYangila($eski['fermer_id'] ?? null);
            Jurnal::ozgarish($maydon, $eski);
        });

        return response()->json(['ok' => true]);
    }

    /** Faqat chegarani o'chirish — kontur raqami va fermer ro'yxatda qoladi */
    public function konturOchir(YerMaydoni $maydon): JsonResponse
    {
        $this->tumanTekshir($maydon->tuman_id);

        $maydon->konturniOchir();
        Jurnal::yoz('kontur_ochirildi', $maydon, ['maydon_ga' => $maydon->maydon_ga]);

        return response()->json(['ok' => true]);
    }

    /** Chizilayotgan konturning maydoni va kesishmalari */
    public function kesishish(Request $r): JsonResponse
    {
        $geo = $this->geometriya($r);

        return response()->json([
            'maydon_ga'   => Geo::maydonGa($geo),
            'kesishmalar' => YerMaydoni::kesishmalar($geo, $r->integer('istisno_id') ?: null),
        ]);
    }

    /** Xarita va mobil ilova uchun kontur xossalari */
    public static function xossalar(YerMaydoni $m): array
    {
        return [
            'id'               => $m->id,
            'kontur_raqami'    => $m->kontur_raqami,
            'tuman_id'         => $m->tuman_id,
            'tuman'            => $m->tuman?->nomi,
            'massiv'           => $m->massiv,
            'fermer_id'        => $m->fermer_id,
            'fermer'           => $m->fermer?->nomi,
            'stir'             => $m->fermer?->stir,
            'rahbar'           => $m->fermer?->rahbar,
            'telefon'          => $m->fermer?->telefon,
            'soliq_qarzi'      => $m->fermer?->soliq_qarzi,
            'faol_topshiriq'   => (int) ($m->fermer?->faol_topshiriq_count ?? 0),
            'toifa'            => $m->fermer?->toifa?->nomi,
            'toifa_rang'       => $m->fermer?->toifa?->rang,
            'yonalishlar'      => $m->fermer?->relationLoaded('yonalishlar') ? $m->fermer->yonalishlar->pluck('nomi')->implode(', ') : null,
            'ekin_turi'        => $m->ekin_turi,
            // Shu yil ekilgan ekin(lar): "Bug'doy (12,5 ga), Sabzavot"
            'bu_yil_ekin'      => $m->relationLoaded('buYilEkinlar')
                ? ($m->buYilEkinlar->map(fn ($e) => $e->ekin . ($e->maydon_ga ? ' (' . rtrim(rtrim(number_format($e->maydon_ga, 2, ',', ''), '0'), ',') . ' ga)' : ''))->implode(', ') ?: null)
                : $m->ekin_turi,
            'hujjat_maydon_ga' => $m->hujjat_maydon_ga,
            'maydon_ga'        => $m->maydon_ga,
            'ijara_boshi'      => $m->ijara_boshi?->format('Y-m-d'),
            'ijara_oxiri'      => $m->ijara_oxiri?->format('Y-m-d'),
            'izoh'             => $m->izoh,
        ];
    }
}
