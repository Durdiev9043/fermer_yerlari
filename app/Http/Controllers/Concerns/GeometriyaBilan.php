<?php

namespace App\Http\Controllers\Concerns;

use App\Models\YerMaydoni;
use App\Support\Geo;
use App\Support\GeoXato;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

trait GeometriyaBilan
{
    /** So'rovdagi 'geometriya' ni tekshirib, MultiPolygon koordinatalarini qaytaradi */
    protected function geometriya(Request $r): array
    {
        $r->validate(['geometriya' => 'required|array'], [
            'geometriya.required' => 'Avval xaritada kontur chizing.',
        ]);

        try {
            return Geo::normalla($r->input('geometriya'));
        } catch (GeoXato $e) {
            throw ValidationException::withMessages(['geometriya' => $e->getMessage()]);
        }
    }

    /** Kesishma bo'lsa va foydalanuvchi rozilik bermagan bo'lsa — 409 javob */
    protected function kesishmaTekshir(Request $r, array $multi, ?int $id = null): ?JsonResponse
    {
        if ($r->boolean('ruxsat_kesishma')) {
            return null;
        }

        $k = YerMaydoni::kesishmalar($multi, $id);

        return $k
            ? response()->json(['message' => 'Kontur boshqa yerlar bilan kesishadi', 'kesishmalar' => $k], 409)
            : null;
    }
}
