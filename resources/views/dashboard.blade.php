@extends('layout')
@section('title', 'Bosh sahifa')

@php($ga = fn ($v) => number_format((float) $v, 2, '.', ' '))

@section('content')
<div class="container-fluid py-4 px-lg-4">
    <div class="row g-3 mb-4">
        @foreach ([
            ['Fermerlar', $fermerSoni, '', route('fermerlar.index')],
            ['Konturlar', $jami->soni, '', route('maydonlar.index')],
            ['Xaritada chizilgan', $jami->chizilgan . ' / ' . $jami->soni, '', route('maydonlar.index', ['holat' => 'chizilgan'])],
            ['Chizilmagan', $jami->soni - $jami->chizilgan, '', route('maydonlar.index', ['holat' => 'chizilmagan'])],
            ['Fermerga biriktirilmagan', $jami->bosh, '', route('maydonlar.index', ['holat' => 'biriktirilmagan'])],
            ['Hujjat bo\'yicha', $ga($jami->hujjat_ga), 'ga', null],
            ['Xarita bo\'yicha', $ga($jami->xarita_ga), 'ga', null],
        ] as [$nom, $qiymat, $birlik, $havola])
            <div class="col-6 col-md-4 col-xl">
                <div class="card shadow-sm h-100"><div class="card-body">
                    <div class="text-muted small">{{ $nom }}</div>
                    <div class="fs-4 fw-bold">
                        @if($havola)<a href="{{ $havola }}" class="text-decoration-none text-reset">{{ $qiymat }}</a>@else{{ $qiymat }}@endif
                        <small class="fs-6">{{ $birlik }}</small>
                    </div>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-8">
            <div class="card shadow-sm h-100 {{ $eslatmalar->contains(fn ($t) => $t->holat() === 'muddati_otgan') ? 'border-danger' : '' }}"><div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-2">Eslatmalar: topshiriqlar</h5>
                    <a href="{{ route('topshiriqlar.index') }}" class="small">Bajarilmagan: {{ $faolTopshiriq }} ta →</a>
                </div>
                @forelse ($eslatmalar as $t)
                    <div class="d-flex justify-content-between gap-2 border-bottom py-1">
                        <div>
                            <a href="{{ route('fermerlar.show', $t->fermer_id) }}#topshiriqlar" class="fw-semibold">{{ $t->fermer?->nomi }}</a>:
                            {{ \Illuminate\Support\Str::limit($t->matn, 120) }}
                        </div>
                        <div class="text-nowrap small">
                            {{ $t->muddat->format('d.m.Y') }}
                            <span class="badge bg-{{ $t->holatRangi() }}">{{ $t->holatNomi() }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-muted mb-0">Muddati o'tgan yoki yaqinlashgan topshiriq yo'q.</p>
                @endforelse
            </div></div>
        </div>
        <div class="col-xl-4">
            <div class="card shadow-sm h-100"><div class="card-body">
                <h5 class="mb-2">Soliq qarzi</h5>
                @if ($qarz && $qarz->soni)
                    <div class="fs-3 fw-bold text-danger">{{ number_format((float) $qarz->jami, 0, '.', ' ') }} <small class="fs-6">so'm</small></div>
                    <a href="{{ route('fermerlar.index', ['filtr' => 'qarzdor']) }}">{{ $qarz->soni }} ta qarzdor fermer →</a>
                @else
                    <p class="text-muted mb-0">Qarzdor fermerlar yo'q.</p>
                @endif
            </div></div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card shadow-sm"><div class="card-body">
                <h5>Tumanlar kesimida</h5>
                <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr>
                        <th>Tuman</th><th class="text-end">Fermerlar</th><th class="text-end">Konturlar</th>
                        <th class="text-end">Chizilgan</th><th class="text-end">Hujjat, ga</th><th class="text-end">Xarita, ga</th>
                    </tr></thead>
                    <tbody>
                    @forelse ($tumanlar as $t)
                        <tr>
                            <td>
                                <a href="{{ route('maydonlar.index', ['tuman_id' => $t->id]) }}">{{ $t->nomi }}</a>
                                @if (auth()->user()->superAdminmi() && $t->viloyat)<div class="small text-muted">{{ $t->viloyat->nomi }}</div>@endif
                            </td>
                            <td class="text-end">{{ $t->fermerlar_count }}</td>
                            <td class="text-end">{{ $t->maydonlar_count }}</td>
                            <td class="text-end">
                                {{ $t->chizilgan_count }}
                                @if($t->maydonlar_count)
                                    <small class="text-muted">({{ round($t->chizilgan_count * 100 / $t->maydonlar_count) }}%)</small>
                                @endif
                            </td>
                            <td class="text-end">{{ $ga($t->maydonlar_sum_hujjat_maydon_ga) }}</td>
                            <td class="text-end">{{ $ga($t->maydonlar_sum_maydon_ga) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">Tumanlar kiritilmagan</td></tr>
                    @endforelse
                    </tbody>
                    @if ($tumanlar->count() > 1)
                        <tfoot class="fw-bold table-light"><tr><td>Jami</td>
                            <td class="text-end">{{ $tumanlar->sum('fermerlar_count') }}</td>
                            <td class="text-end">{{ $tumanlar->sum('maydonlar_count') }}</td>
                            <td class="text-end">{{ $tumanlar->sum('chizilgan_count') }}</td>
                            <td class="text-end">{{ $ga($tumanlar->sum('maydonlar_sum_hujjat_maydon_ga')) }}</td>
                            <td class="text-end">{{ $ga($tumanlar->sum('maydonlar_sum_maydon_ga')) }}</td></tr></tfoot>
                    @endif
                </table>
                </div>
            </div></div>
        </div>

        <div class="col-xl-5">
            @if ($toifalar->isNotEmpty())
            <div class="card shadow-sm mb-4"><div class="card-body">
                <h5>Fermer toifalari</h5>
                <table class="table table-sm mb-0">
                    @foreach ($toifalar as $t)
                        <tr>
                            <td><span class="badge" style="background: {{ $t->rang }}; color: {{ $t->matnRangi() }}">{{ $t->nomi }}</span></td>
                            <td class="text-end"><a href="{{ route('fermerlar.index', ['toifa_id' => $t->id]) }}">{{ $t->fermerlar_count }} ta fermer</a></td>
                        </tr>
                    @endforeach
                    @if ($toifasiz)
                        <tr><td class="text-muted">Toifasiz</td><td class="text-end"><a href="{{ route('fermerlar.index', ['toifa_id' => 'yoq']) }}">{{ $toifasiz }} ta fermer</a></td></tr>
                    @endif
                </table>
            </div></div>
            @endif

            @if ($yonalishlar->isNotEmpty())
            <div class="card shadow-sm mb-4"><div class="card-body">
                <h5>Fermer yo'nalishlari</h5>
                <table class="table table-sm mb-0">
                    @foreach ($yonalishlar as $y)
                        <tr>
                            <td>{{ $y->nomi }}</td>
                            <td class="text-end"><a href="{{ route('fermerlar.index', ['yonalish_id' => $y->id]) }}">{{ $y->fermerlar_count }} ta fermer</a></td>
                        </tr>
                    @endforeach
                </table>
            </div></div>
            @endif

            <div class="card shadow-sm mb-4"><div class="card-body">
                <h5 class="d-flex justify-content-between">Ekin turlari <a href="{{ route('hisobotlar', ['bolim' => 'ekinlar']) }}" class="small fw-normal">Batafsil hisobot →</a></h5>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Ekin</th><th class="text-end">Konturlar</th><th class="text-end">Maydon, ga</th></tr></thead>
                    <tbody>
                    @forelse ($ekinlar as $e)
                        <tr><td>{{ $e->ekin }}</td><td class="text-end">{{ $e->soni }}</td><td class="text-end">{{ $ga($e->ga) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">Ma'lumot yo'q</td></tr>
                    @endforelse
                    </tbody>
                    @if (count($ekinlar))
                        <tfoot class="fw-bold table-light"><tr><td>Jami</td>
                            <td class="text-end">{{ collect($ekinlar)->sum('soni') }}</td><td class="text-end">{{ $ga(collect($ekinlar)->sum('ga')) }}</td></tr></tfoot>
                    @endif
                </table>
            </div></div>

            <div class="card shadow-sm"><div class="card-body">
                <h5>Ijarasi 60 kun ichida tugaydi</h5>
                <ul class="list-group list-group-flush">
                    @forelse ($tugayotgan as $m)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>
                                <a href="{{ route('xarita', ['maydon' => $m->id]) }}">{{ $m->kontur_raqami }}</a>
                                — {{ $m->fermer?->nomi ?? '—' }}
                                <small class="text-muted">({{ $m->tuman?->nomi }})</small>
                            </span>
                            <span class="badge bg-warning text-dark">{{ $m->ijara_oxiri->format('d.m.Y') }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Yo'q</li>
                    @endforelse
                </ul>
            </div></div>
        </div>
    </div>
</div>
@endsection
