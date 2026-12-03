<?php

namespace App\Http\Controllers;

use App\Models\Fermer;
use App\Models\FermerToifa;
use App\Models\FermerYonalish;
use App\Models\Topshiriq;
use App\Models\Tuman;
use App\Models\YerMaydoni;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $jami = YerMaydoni::ruxsatli()->toBase()->selectRaw("
            COUNT(*)                                   AS soni,
            COUNT(chegara)                             AS chizilgan,
            SUM(CASE WHEN fermer_id IS NULL THEN 1 ELSE 0 END) AS bosh,
            COALESCE(SUM(hujjat_maydon_ga), 0)         AS hujjat_ga,
            COALESCE(SUM(maydon_ga), 0)                AS xarita_ga
        ")->first();

        // Eslatmalar: muddati o'tgan yoki 3 kun ichida tugaydigan bajarilmagan topshiriqlar
        $eslatmalar = Topshiriq::ruxsatli()->faol()->with('fermer:id,nomi,telefon')
            ->whereNotNull('muddat')->whereDate('muddat', '<=', today()->addDays(3))
            ->muhimlikBoyicha()->limit(15)->get();

        return view('dashboard', [
            'eslatmalar'    => $eslatmalar,
            'toifalar'      => FermerToifa::ruxsatli()->withCount(['fermerlar' => fn ($q) => $q->ruxsatli()])
                ->orderBy('tartib')->orderBy('nomi')->get(),
            'toifasiz'      => Fermer::ruxsatli()->whereNull('toifa_id')->count(),
            'yonalishlar'   => FermerYonalish::withCount(['fermerlar' => fn ($q) => $q->ruxsatli()])
                ->orderBy('tartib')->orderBy('nomi')->get(),
            'faolTopshiriq' => Topshiriq::ruxsatli()->faol()->count(),
            'qarz'          => Fermer::ruxsatli()->where('soliq_qarzi', '>', 0)->toBase()
                ->selectRaw('COUNT(*) AS soni, COALESCE(SUM(soliq_qarzi), 0) AS jami')->first(),
            'jami'       => $jami,
            'fermerSoni' => Fermer::ruxsatli()->count(),
            'tumanlar'   => Tuman::ruxsatli()->with('viloyat:id,nomi')
                ->withCount([
                    'fermerlar',
                    'maydonlar',
                    'maydonlar as chizilgan_count' => fn ($q) => $q->whereNotNull('chegara'),
                ])
                ->withSum('maydonlar', 'hujjat_maydon_ga')
                ->withSum('maydonlar', 'maydon_ga')
                ->orderBy('nomi')->get(),
            'ekinlar'    => YerMaydoni::ruxsatli()->toBase()
                ->selectRaw("COALESCE(NULLIF(ekin_turi, ''), 'Belgilanmagan') AS ekin, COUNT(*) AS soni,
                             COALESCE(SUM(COALESCE(maydon_ga, hujjat_maydon_ga)), 0) AS ga")
                ->groupByRaw('1')->orderByDesc('ga')->get(),
            'tugayotgan' => YerMaydoni::ruxsatli()->yengil()->with(['fermer:id,nomi', 'tuman:id,nomi'])
                ->whereBetween('ijara_oxiri', [today(), today()->addDays(60)])
                ->orderBy('ijara_oxiri')->limit(20)->get(),
        ]);
    }
}
