<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\XaritaController;
use App\Models\Fermer;
use App\Models\User;
use App\Models\YerMaydoni;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Mobil ilova uchun API (Sanctum token bilan).
 * Xarita, chizish va saqlash amallari XaritaController orqali — sayt bilan bir xil qoidalar.
 */
class MobilController extends Controller
{
    /** POST /api/v1/kirish  {login, password, qurilma?} → {token, foydalanuvchi} */
    public function kirish(Request $r): JsonResponse
    {
        $d = $r->validate([
            'login'    => 'required|string',
            'password' => 'required|string',
            'qurilma'  => 'nullable|string|max:100',
        ]);

        $u = User::where('login', $d['login'])->first();

        if (! $u || ! $u->faol || ! Hash::check($d['password'], $u->password)) {
            throw ValidationException::withMessages([
                'login' => "Login yoki parol noto'g'ri, yoki foydalanuvchi bloklangan.",
            ]);
        }

        $u->forceFill(['oxirgi_kirish' => now()])->save();
        $token = $u->createToken($d['qurilma'] ?? 'mobil')->plainTextToken;

        return response()->json([
            'token'        => $token,
            'foydalanuvchi'=> $this->foydalanuvchi($u),
        ]);
    }

    /** GET /api/v1/men */
    public function men(Request $r): JsonResponse
    {
        return response()->json($this->foydalanuvchi($r->user()));
    }

    /** POST /api/v1/chiqish — joriy tokenni bekor qilish */
    public function chiqish(Request $r): JsonResponse
    {
        $token = $r->user()->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json(['ok' => true]);
    }

    /** GET /api/v1/tumanlar */
    public function tumanRoyxati(): JsonResponse
    {
        return response()->json($this->tumanlar());
    }

    /** GET /api/v1/fermerlar?tuman_id= */
    public function fermerlar(Request $r): JsonResponse
    {
        return response()->json(
            Fermer::ruxsatli()
                ->when($r->filled('tuman_id'), fn ($q) => $q->where('tuman_id', $r->integer('tuman_id')))
                ->orderBy('nomi')
                ->get(['id', 'nomi', 'stir', 'tuman_id'])
        );
    }

    /** GET /api/v1/maydonlar/{id} — kontur tafsilotlari va egalik tarixi */
    public function maydon(YerMaydoni $maydon): JsonResponse
    {
        $this->tumanTekshir($maydon->tuman_id);
        $maydon->load(YerMaydoni::fermerBilan());

        $tarix = $maydon->tarix()->with('fermer:id,nomi,stir')->orderByDesc('dan')->orderByDesc('id')->get()
            ->map(fn ($t) => [
                'fermer' => $t->fermer?->nomi,
                'stir'   => $t->fermer?->stir,
                'dan'    => $t->dan?->format('Y-m-d'),
                'gacha'  => $t->gacha?->format('Y-m-d'),
            ]);

        return response()->json([
            'kontur' => XaritaController::xossalar($maydon) + [
                'chizilgan'  => $maydon->chizilganmi(),
                'geometriya' => $maydon->geojson ? json_decode($maydon->geojson) : null,
            ],
            'tarix'  => $tarix,
            // Yillar bo'yicha ekilgan ekinlar (yangi yil birinchi)
            'ekinlar' => $maydon->ekinlar()->with('fermer:id,nomi')->orderByDesc('yil')->orderBy('id')->get()->map(fn ($e) => $e->toApi()),
            // Fermerning to'liq ma'lumoti: rahbar, telefon, soliq qarzi, yillik rejalar, topshiriqlar
            'fermer' => $maydon->fermer_id ? Fermer::find($maydon->fermer_id)?->karta() : null,
        ]);
    }

    /** GET /api/v1/fermerlar/{id} — fermerning to'liq kartasi */
    public function fermer(Fermer $fermer): JsonResponse
    {
        $this->tumanTekshir($fermer->tuman_id);

        $konturlar = YerMaydoni::yengil()->where('fermer_id', $fermer->id)->orderBy('kontur_raqami')->get()
            ->map(fn ($m) => ['id' => $m->id, 'kontur_raqami' => $m->kontur_raqami, 'maydon_ga' => $m->maydon_ga, 'chizilgan' => $m->chizilganmi()]);

        return response()->json($fermer->karta() + ['konturlar' => $konturlar]);
    }

    /** GET /api/v1/nuqta?lat=&lng= — shu nuqta qaysi kontur ichida (o'z tumani bo'yicha) */
    public function nuqta(Request $r): JsonResponse
    {
        $d = $r->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);
        $lat = (float) $d['lat'];
        $lng = (float) $d['lng'];

        $m = YerMaydoni::ruxsatli()->yengil()->with(YerMaydoni::fermerBilan())
            ->whereNotNull('chegara')
            ->where('min_lng', '<=', $lng)->where('max_lng', '>=', $lng)
            ->where('min_lat', '<=', $lat)->where('max_lat', '>=', $lat)
            ->whereRaw('ST_Contains(chegara, ST_GeomFromText(?, 0))', [sprintf('POINT(%.8F %.8F)', $lng, $lat)])
            ->first();

        return response()->json(['kontur' => $m ? XaritaController::xossalar($m) : null]);
    }

    private function foydalanuvchi(User $u): array
    {
        $u->loadMissing(['tuman:id,nomi', 'viloyat:id,nomi', 'punkt:id,nomi']);
        $gate = Gate::forUser($u);

        return [
            'id'        => $u->id,
            'name'      => $u->name,
            'login'     => $u->login,
            'rol'       => $u->rol,
            'rol_nomi'  => $u->rolNomi(),
            'daraja'    => $u->daraja(),
            'viloyat'   => $u->viloyat ? ['id' => $u->viloyat->id, 'nomi' => $u->viloyat->nomi] : null,
            'tuman'     => $u->daraja() === 'tuman' && $u->tuman ? ['id' => $u->tuman->id, 'nomi' => $u->tuman->nomi] : null,
            // true — bir nechta tumanni ko'radi va ilovada tumanni o'zi tanlaydi
            'tuman_tanlash' => $u->kopTumanlimi(),
            // Punkt xodimi: hosil faqat shu punkt nomidan yoziladi
            'punkt'     => $u->punktCheklovi() !== null && $u->punkt ? ['id' => $u->punkt->id, 'nomi' => $u->punkt->nomi] : null,
            'ruxsatlar' => collect(User::RUXSATLAR)->mapWithKeys(fn ($p) => [$p => $gate->allows($p)])->all(),
        ];
    }
}
