<?php

namespace App\Http\Controllers;

use App\Models\Fermer;
use App\Models\YerMaydoni;
use App\Support\Geo;
use App\Support\GeoXato;
use App\Support\Jurnal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    private const CSV_USTUNLAR = [
        'kontur_raqami', 'stir', 'massiv', 'hujjat_maydon_ga', 'ekin_turi', 'ijara_boshi', 'ijara_oxiri', 'izoh',
    ];

    public function sahifa()
    {
        return view('import.index', ['tumanlar' => $this->tumanlar()]);
    }

    /** Bo'sh CSV namunasi (Excel'da to'ldirib, "CSV UTF-8" qilib saqlash uchun) */
    public function namuna(): StreamedResponse
    {
        return response()->streamDownload(function () {
            echo "\xEF\xBB\xBF" . implode(';', self::CSV_USTUNLAR) . "\n";
            echo "125;123456789;Navbahor massivi;12,5;Paxta;01.01.2024;31.12.2033;\n";
        }, 'konturlar_namuna.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** CSV: kontur raqamlari, fermer STIR, hujjat bo'yicha maydon va h.k. (chegarasiz) */
    public function csv(Request $r)
    {
        $this->tumanniMajburla($r);
        $r->validate([
            'tuman_id' => 'required|integer|exists:tumanlar,id',
            'fayl'     => 'required|file|max:20480',
        ]);
        $tumanId = $r->integer('tuman_id');
        $this->tumanTekshir($tumanId);

        $qatorlar = $this->csvOqi($r->file('fayl')->getRealPath());
        if ($qatorlar === null) {
            return back()->with('xato', "Faylda 'kontur_raqami' ustuni topilmadi. Namuna fayldagi ustun nomlaridan foydalaning.");
        }

        $fermerlar = Fermer::where('tuman_id', $tumanId)->pluck('id', 'stir');
        $yangi = 0;
        $yangilandi = 0;
        $xatolar = [];

        foreach ($qatorlar as $i => $q) {
            $n = $i + 2; // 1-qator — sarlavha
            $kontur = trim($q['kontur_raqami'] ?? '');
            if ($kontur === '') {
                $xatolar[] = "{$n}-qator: kontur raqami bo'sh";
                continue;
            }

            $data = [];
            foreach (['massiv', 'ekin_turi', 'izoh'] as $k) {
                if (trim($q[$k] ?? '') !== '') {
                    $data[$k] = trim($q[$k]);
                }
            }

            if (isset($data['ekin_turi'])) {
                $nomlar = array_filter(array_map('trim', explode(',', $data['ekin_turi'])));
                $yoq = array_filter($nomlar, fn ($n) => ! \App\Models\EkinTuri::top($n, false));
                if ($yoq) {
                    $xatolar[] = "{$n}-qator ({$kontur}): ekin turlari ro'yxatida yo'q — " . implode(', ', $yoq);
                    continue;
                }
                $data['ekin_turi'] = implode(', ', array_map(fn ($n) => \App\Support\Ekin::rasmiy($n), $nomlar));
            }

            $stir = preg_replace('/\D/', '', $q['stir'] ?? '');
            if ($stir !== '') {
                if (! isset($fermerlar[$stir])) {
                    $xatolar[] = "{$n}-qator ({$kontur}): STIR {$stir} bo'yicha bu tumanda fermer topilmadi";
                    continue;
                }
                $data['fermer_id'] = $fermerlar[$stir];
            }

            $ga = str_replace([' ', ','], ['', '.'], trim($q['hujjat_maydon_ga'] ?? ''));
            if ($ga !== '') {
                if (! is_numeric($ga) || $ga < 0) {
                    $xatolar[] = "{$n}-qator ({$kontur}): maydon noto'g'ri — {$ga}";
                    continue;
                }
                $data['hujjat_maydon_ga'] = (float) $ga;
            }

            foreach (['ijara_boshi', 'ijara_oxiri'] as $k) {
                if (trim($q[$k] ?? '') !== '') {
                    $sana = $this->sana($q[$k]);
                    if (! $sana) {
                        $xatolar[] = "{$n}-qator ({$kontur}): sana noto'g'ri — {$q[$k]}";
                        continue 2;
                    }
                    $data[$k] = $sana;
                }
            }

            DB::transaction(function () use ($tumanId, $kontur, $data, &$yangi, &$yangilandi) {
                $m = YerMaydoni::firstOrNew(['tuman_id' => $tumanId, 'kontur_raqami' => $kontur]);
                $yangimi = ! $m->exists;
                $eskiFermer = $m->fermer_id;
                $m->fill($data)->save();
                $m->tarixniYangila($eskiFermer);
                $yangimi ? $yangi++ : $yangilandi++;
            });
        }

        Jurnal::oddiy('import', 'YerMaydoni', $tumanId, [
            'fayl' => $r->file('fayl')->getClientOriginalName(),
            'yangi' => $yangi, 'yangilandi' => $yangilandi, 'xatolar' => count($xatolar),
        ], 'CSV import');

        return back()->with('natija', compact('yangi', 'yangilandi', 'xatolar'));
    }

    /** GeoJSON (QGIS'dan, EPSG:4326): konturlar chegarasi kontur raqami bo'yicha biriktiriladi */
    public function geojson(Request $r)
    {
        $this->tumanniMajburla($r);
        $r->validate([
            'tuman_id'     => 'required|integer|exists:tumanlar,id',
            'fayl'         => 'required|file|max:51200',
            'kontur_maydon'=> 'required|string|max:100',
        ]);
        $tumanId = $r->integer('tuman_id');
        $this->tumanTekshir($tumanId);
        $ustigaYoz = $r->boolean('ustiga_yozish');
        $prop = $r->input('kontur_maydon');

        $fc = json_decode((string) file_get_contents($r->file('fayl')->getRealPath()), true);
        if (($fc['type'] ?? null) !== 'FeatureCollection' || ! is_array($fc['features'] ?? null)) {
            return back()->with('xato', 'Fayl GeoJSON FeatureCollection emas.');
        }

        $yangi = 0;
        $yangilandi = 0;
        $xatolar = [];

        foreach ($fc['features'] as $i => $f) {
            $n = $i + 1;
            $kontur = trim((string) ($f['properties'][$prop] ?? ''));
            if ($kontur === '') {
                $xatolar[] = "{$n}-obyekt: '{$prop}' maydoni bo'sh yoki yo'q";
                continue;
            }

            try {
                $geo = Geo::normalla($f['geometry'] ?? null);
            } catch (GeoXato $e) {
                $xatolar[] = "{$n}-obyekt ({$kontur}): " . $e->getMessage();
                continue;
            }

            $m = YerMaydoni::firstOrNew(['tuman_id' => $tumanId, 'kontur_raqami' => $kontur]);
            if ($m->exists && $m->chizilganmi() && ! $ustigaYoz) {
                $xatolar[] = "{$n}-obyekt ({$kontur}): allaqachon chizilgan, o'tkazib yuborildi";
                continue;
            }

            try {
                DB::transaction(function () use ($m, $geo) {
                    $m->chegaraniOrnat($geo);
                    $m->save();
                });
                $m->wasRecentlyCreated ? $yangi++ : $yangilandi++;
            } catch (\Throwable $e) {
                $xatolar[] = "{$n}-obyekt ({$kontur}): " . $e->getMessage();
            }
        }

        Jurnal::oddiy('import', 'YerMaydoni', $tumanId, [
            'fayl' => $r->file('fayl')->getClientOriginalName(),
            'yangi' => $yangi, 'chegarasi_biriktirildi' => $yangilandi, 'xatolar' => count($xatolar),
        ], 'GeoJSON import');

        return back()->with('natija', compact('yangi', 'yangilandi', 'xatolar'));
    }

    // ---------- yordamchilar ----------

    /** CSV ni o'qib, [ ['kontur_raqami' => .., ...], ... ] qaytaradi */
    private function csvOqi(string $yol): ?array
    {
        $matn = (string) file_get_contents($yol);
        if (! mb_check_encoding($matn, 'UTF-8')) {
            $matn = mb_convert_encoding($matn, 'UTF-8', 'Windows-1251');
        }
        $matn = preg_replace('/^\xEF\xBB\xBF/', '', $matn);

        $birinchi = strtok($matn, "\n");
        $ajratgich = substr_count($birinchi, ';') >= substr_count($birinchi, ',') ? ';' : ',';

        $f = fopen('php://temp', 'r+');
        fwrite($f, $matn);
        rewind($f);

        $sarlavha = fgetcsv($f, 0, $ajratgich);
        if (! $sarlavha) {
            return null;
        }
        $sarlavha = array_map(fn ($s) => mb_strtolower(trim((string) $s)), $sarlavha);
        if (! in_array('kontur_raqami', $sarlavha, true)) {
            return null;
        }

        $natija = [];
        while (($qator = fgetcsv($f, 0, $ajratgich)) !== false) {
            if (count(array_filter($qator, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $qator = array_pad(array_slice($qator, 0, count($sarlavha)), count($sarlavha), '');
            $natija[] = array_combine($sarlavha, $qator);
        }
        fclose($f);

        return $natija;
    }

    private function sana(string $s): ?string
    {
        $s = trim($s);
        foreach (['Y-m-d', 'd.m.Y', 'j.n.Y', 'd/m/Y', 'j/n/Y', 'd-m-Y'] as $format) {
            $d = \DateTime::createFromFormat('!' . $format, $s);
            if ($d && $d->format($format) === $s) {
                return $d->format('Y-m-d');
            }
        }

        return null;
    }
}
