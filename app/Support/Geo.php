<?php

namespace App\Support;

/**
 * Kontur geometriyasi bilan ishlash (MySQL uchun, PostGIS'siz).
 *
 * Ichki format — MultiPolygon koordinatalari:
 *   [ [ [ [lng, lat], [lng, lat], ... ],  ← tashqi chegara
 *       [ ... ]                           ← ichki teshik (bo'lsa)
 *     ],
 *     ...                                 ← keyingi poligon
 *   ]
 */
final class Geo
{
    // WGS84 ellipsoidi
    private const A  = 6378137.0;
    private const E2 = 0.00669437999014;

    /**
     * GeoJSON geometriyani tekshirib, MultiPolygon koordinatalariga keltiradi.
     *
     * @throws GeoXato
     */
    public static function normalla(mixed $g): array
    {
        if (! is_array($g) || ! isset($g['type'], $g['coordinates']) || ! is_array($g['coordinates'])) {
            throw new GeoXato('Kontur geometriyasi topilmadi.');
        }

        $poligonlar = match ($g['type']) {
            'Polygon'      => [$g['coordinates']],
            'MultiPolygon' => $g['coordinates'],
            default        => throw new GeoXato("Faqat Polygon yoki MultiPolygon qabul qilinadi ({$g['type']} keldi)."),
        };

        $natija = [];
        foreach ($poligonlar as $poly) {
            if (! is_array($poly) || ! $poly) {
                throw new GeoXato("Poligon bo'sh.");
            }

            $halqalar = [];
            foreach ($poly as $halqa) {
                $h = [];
                foreach ((array) $halqa as $p) {
                    if (! is_array($p) || count($p) < 2 || ! is_numeric($p[0]) || ! is_numeric($p[1])) {
                        throw new GeoXato("Koordinata noto'g'ri.");
                    }
                    $lng = (float) $p[0];
                    $lat = (float) $p[1];
                    if ($lng < -180 || $lng > 180 || $lat < -90 || $lat > 90) {
                        throw new GeoXato("Koordinatalar WGS84 (EPSG:4326) da emas. QGIS'da eksport qilishda CRS ni EPSG:4326 qilib tanlang.");
                    }
                    $nuqta = [round($lng, 8), round($lat, 8)];
                    if (! $h || end($h) !== $nuqta) { // ketma-ket takrorlanganini olib tashlash
                        $h[] = $nuqta;
                    }
                }

                if ($h && $h[0] !== end($h)) {
                    $h[] = $h[0]; // halqani yopish
                }
                if (count($h) < 4) {
                    throw new GeoXato("Kontur kamida 3 ta nuqtadan iborat bo'lishi kerak.");
                }
                if (self::ozKesishadi($h)) {
                    throw new GeoXato("Kontur chegarasi o'zini o'zi kesib o'tgan. Chiziqlar kesishmasligi kerak.");
                }
                $halqalar[] = $h;
            }
            $natija[] = $halqalar;
        }

        if (self::maydonM2($natija) <= 0) {
            throw new GeoXato('Kontur maydoni nolga teng.');
        }

        return $natija;
    }

    /** Maydon, gektar (ellipsoid bo'yicha, dalalar uchun aniqlik 0.01% atrofida) */
    public static function maydonGa(array $multi): float
    {
        return round(self::maydonM2($multi) / 10000, 4);
    }

    /** 1 gradusning shu kenglikdagi uzunligi, metr: [uzunlik (lng) bo'yicha, kenglik (lat) bo'yicha] */
    public static function masshtab(float $lat): array
    {
        $f = deg2rad($lat);
        $w = sqrt(1 - self::E2 * sin($f) ** 2);
        $n = self::A / $w;                       // birinchi vertikal egrilik radiusi
        $m = self::A * (1 - self::E2) / $w ** 3; // meridian egrilik radiusi

        return [deg2rad(1) * $n * cos($f), deg2rad(1) * $m];
    }

    /** [minLng, minLat, maxLng, maxLat] */
    public static function bbox(array $multi): array
    {
        $x1 = $y1 = INF;
        $x2 = $y2 = -INF;
        foreach ($multi as $poly) {
            foreach ($poly[0] as [$x, $y]) {
                $x1 = min($x1, $x); $x2 = max($x2, $x);
                $y1 = min($y1, $y); $y2 = max($y2, $y);
            }
        }

        return [$x1, $y1, $x2, $y2];
    }

    /** MySQL ST_GeomFromText uchun WKT (x = lng, y = lat) */
    public static function wkt(array $multi): string
    {
        $poligonlar = array_map(
            fn ($poly) => '(' . implode(',', array_map(
                fn ($h) => '(' . implode(',', array_map(fn ($p) => sprintf('%.8F %.8F', $p[0], $p[1]), $h)) . ')',
                $poly
            )) . ')',
            $multi
        );

        return 'MULTIPOLYGON(' . implode(',', $poligonlar) . ')';
    }

    public static function geojson(array $multi): string
    {
        return json_encode(['type' => 'MultiPolygon', 'coordinates' => $multi]);
    }

    // ---------- ichki ----------

    private static function maydonM2(array $multi): float
    {
        [$x1, $y1, $x2, $y2] = self::bbox($multi);
        $lng0 = ($x1 + $x2) / 2;
        $lat0 = ($y1 + $y2) / 2;
        [$kx, $ky] = self::masshtab($lat0);

        $jami = 0.0;
        foreach ($multi as $poly) {
            foreach ($poly as $i => $h) {
                $s = 0.0;
                for ($k = 0, $c = count($h) - 1; $k < $c; $k++) {
                    $ax = ($h[$k][0] - $lng0) * $kx;     $ay = ($h[$k][1] - $lat0) * $ky;
                    $bx = ($h[$k + 1][0] - $lng0) * $kx; $by = ($h[$k + 1][1] - $lat0) * $ky;
                    $s += $ax * $by - $bx * $ay;
                }
                $a = abs($s) / 2;
                $jami += $i === 0 ? $a : -$a; // teshiklar ayiriladi
            }
        }

        return max(0.0, $jami);
    }

    private static function ozKesishadi(array $h): bool
    {
        $n = count($h) - 1; // kesmalar soni
        if ($n > 3000) {
            return false; // juda katta konturlarda tekshirish sekin — o'tkazib yuboramiz
        }

        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                if ($j === $i + 1 || ($i === 0 && $j === $n - 1)) {
                    continue; // qo'shni kesmalar
                }
                if (self::kesmalarKesishadi($h[$i], $h[$i + 1], $h[$j], $h[$j + 1])) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function kesmalarKesishadi(array $p1, array $p2, array $p3, array $p4): bool
    {
        $d1 = self::yonalish($p3, $p4, $p1);
        $d2 = self::yonalish($p3, $p4, $p2);
        $d3 = self::yonalish($p1, $p2, $p3);
        $d4 = self::yonalish($p1, $p2, $p4);

        if ($d1 * $d2 < 0 && $d3 * $d4 < 0) {
            return true;
        }

        return ($d1 === 0 && self::kesmadami($p3, $p4, $p1))
            || ($d2 === 0 && self::kesmadami($p3, $p4, $p2))
            || ($d3 === 0 && self::kesmadami($p1, $p2, $p3))
            || ($d4 === 0 && self::kesmadami($p1, $p2, $p4));
    }

    /** -1, 0, 1 */
    private static function yonalish(array $a, array $b, array $c): int
    {
        $v = ($b[0] - $a[0]) * ($c[1] - $a[1]) - ($b[1] - $a[1]) * ($c[0] - $a[0]);

        return abs($v) < 1e-18 ? 0 : ($v > 0 ? 1 : -1);
    }

    private static function kesmadami(array $a, array $b, array $p): bool
    {
        return $p[0] >= min($a[0], $b[0]) && $p[0] <= max($a[0], $b[0])
            && $p[1] >= min($a[1], $b[1]) && $p[1] <= max($a[1], $b[1]);
    }
}
