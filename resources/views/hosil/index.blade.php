@extends('layout')
@section('title', 'Hosil topshirish')

@php($t = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', ' '), '0'), ','))

@section('content')
<div class="container-fluid py-4 px-lg-4">
    <h4 class="mb-3">Kunlik hosil topshirish</h4>

    @can('hosil')
        <div class="card shadow-sm mb-3"><div class="card-body">
            <h6>Hosil topshirildi</h6>
            @include('hosil._forma')
            <div class="small text-muted mt-1">
                "Qarz uzish uchun" tanlansa, fermerning shu punktdan qarzi summa miqdorida kamayadi. Topshirilgan hosil yillik rejaning "bajarildi" qiymatiga ham avtomatik qo'shiladi.
            </div>
        </div></div>
    @endcan

    <form class="row g-2 mb-3">
        <div class="col-6 col-md-2"><label class="small text-muted">Sanadan</label><input type="date" name="dan" value="{{ $dan->format('Y-m-d') }}" class="form-control"></div>
        <div class="col-6 col-md-2"><label class="small text-muted">Sanagacha</label><input type="date" name="gacha" value="{{ $gacha->format('Y-m-d') }}" class="form-control"></div>
        @if ($tumanlar->count() > 1)
            <div class="col-md-2"><label class="small text-muted">Tuman</label>
                <select name="tuman_id" class="form-select"><option value="">Barchasi</option>
                    @foreach ($tumanlar as $tm)<option value="{{ $tm->id }}" @selected(request('tuman_id') == $tm->id)>{{ $tm->nomi }}</option>@endforeach
                </select></div>
        @endif
        <div class="col-md-2"><label class="small text-muted">Punkt</label>
            <select name="punkt_id" class="form-select"><option value="">Barchasi</option>
                @foreach ($punktlar as $p)<option value="{{ $p->id }}" @selected(request('punkt_id') == $p->id)>{{ $p->nomi }}</option>@endforeach
            </select></div>
        <div class="col-md-2"><label class="small text-muted">Fermer</label>
            <select name="fermer_id" class="form-select"><option value="">Barchasi</option>
                @foreach ($fermerlar as $f)<option value="{{ $f->id }}" @selected(request('fermer_id') == $f->id)>{{ $f->nomi }}</option>@endforeach
            </select></div>
        <div class="col-6 col-md-1"><label class="small text-muted">Ekin</label>
            <select name="ekin" class="form-select"><option value="">Hammasi</option>
                @foreach ($ekinlar as $e)<option value="{{ $e->nomi }}" @selected(request('ekin') === $e->nomi)>{{ $e->nomi }}</option>@endforeach
            </select></div>
        <div class="col-6 col-md-1"><label class="small text-muted">Turi</label>
            <select name="turi" class="form-select"><option value="">Hammasi</option>
                @foreach (\App\Models\HosilTopshirish::TURLAR as $k => $v)<option value="{{ $k }}" @selected(request('turi') === $k)>{{ $v }}</option>@endforeach
            </select></div>
        <div class="col-md-12 col-lg-auto d-flex align-items-end gap-2">
            <button class="btn btn-outline-secondary">Ko'rsatish</button>
            <a href="{{ route('hosil.index', ['dan' => now()->startOfYear()->format('Y-m-d'), 'gacha' => today()->format('Y-m-d')]) }}" class="btn btn-outline-secondary">Yil boshidan</a>
        </div>
    </form>

    <div class="row g-3 mb-3">
        @foreach ([
            ['Jami topshirildi', $t($jami->miqdor) . ' t', ''],
            ['Pullik', $t($jami->pullik) . ' t', 'text-success'],
            ['Qarz uzish uchun', $t($jami->qarz_uzish) . ' t', 'text-warning'],
            ['Summa', number_format((float) $jami->summa, 0, '.', ' ') . " so'm", ''],
            ['Yozuvlar', $jami->soni, ''],
        ] as [$nom, $qiymat, $rang])
            <div class="col-6 col-md">
                <div class="card shadow-sm h-100"><div class="card-body py-2">
                    <div class="small text-muted">{{ $nom }}</div>
                    <div class="fs-5 fw-bold {{ $rang }}">{{ $qiymat }}</div>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-xl-4">
            <div class="card shadow-sm"><div class="card-body">
                <h6>Kunlar kesimida</h6>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Sana</th><th>Ekin</th><th class="text-end">Jami, t</th><th class="text-end">Qarz uzish, t</th><th class="text-end">Fermer</th></tr></thead>
                    <tbody>
                    @forelse ($kunlik as $k)
                        <tr>
                            <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($k->sana)->format('d.m.Y') }}</td>
                            <td>{{ $k->ekin }}</td>
                            <td class="text-end">{{ $t($k->miqdor) }}</td>
                            <td class="text-end">{{ $t($k->qarz_uzish) }}</td>
                            <td class="text-end">{{ $k->fermerlar }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">Ma'lumot yo'q</td></tr>
                    @endforelse
                    </tbody>
                    @if ($kunlik->isNotEmpty())
                        <tfoot class="fw-bold table-light"><tr><td colspan="2">Jami</td>
                            <td class="text-end">{{ $t($kunlik->sum('miqdor')) }}</td><td class="text-end">{{ $t($kunlik->sum('qarz_uzish')) }}</td><td></td></tr></tfoot>
                    @endif
                </table>
            </div></div>

            @if ($sinflar->whereNotNull('sinf')->isNotEmpty())
                <div class="card shadow-sm mt-3"><div class="card-body">
                    <h6>Sinflar kesimida</h6>
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Ekin</th><th>Sinf</th><th class="text-end">Jami, t</th><th class="text-end">Pullik</th><th class="text-end">Qarz uzish</th><th class="text-end">Summa</th></tr></thead>
                        <tbody>
                        @foreach ($sinflar as $sf)
                            <tr><td>{{ $sf->ekin }}</td><td>{{ $sf->sinf ?? '—' }}</td><td class="text-end fw-semibold">{{ $t($sf->miqdor) }}</td>
                                <td class="text-end">{{ $t($sf->pullik) }}</td><td class="text-end">{{ $t($sf->qarz_uzish) }}</td>
                                <td class="text-end">{{ number_format((float) $sf->summa, 0, '.', ' ') }}</td></tr>
                        @endforeach
                        </tbody>
                        <tfoot class="fw-bold table-light"><tr><td colspan="2">Jami</td>
                            <td class="text-end">{{ $t($sinflar->sum('miqdor')) }}</td><td class="text-end">{{ $t($sinflar->sum('pullik')) }}</td>
                            <td class="text-end">{{ $t($sinflar->sum('qarz_uzish')) }}</td><td class="text-end">{{ number_format((float) $sinflar->sum('summa'), 0, '.', ' ') }}</td></tr></tfoot>
                    </table>
                </div></div>
            @endif
        </div>
        <div class="col-xl-8">
            <div class="card shadow-sm"><div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Sana</th><th>Fermer</th><th>Punkt</th><th>Ekin, sinf</th><th class="text-end">Miqdor, t</th><th class="text-end">Summa, so'm</th><th>Turi</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($royxat as $h)
                        <tr>
                            <td class="text-nowrap">{{ $h->sana->format('d.m.Y') }}</td>
                            <td><a href="{{ route('fermerlar.show', $h->fermer_id) }}#hosil">{{ $h->fermer?->nomi }}</a></td>
                            <td class="small">{{ $h->punkt?->nomi }}</td>
                            <td>{{ $h->ekin }}@if($h->sinf) <span class="small text-muted">· {{ $h->sinf }}</span>@endif</td>
                            <td class="text-end">{{ $t($h->miqdor) }}</td>
                            <td class="text-end">{{ $h->summa !== null ? number_format($h->summa, 0, '.', ' ') : '—' }}</td>
                            <td><span class="badge {{ $h->turi === 'qarz_uzish' ? 'bg-warning text-dark' : 'bg-success' }}">{{ $h->turiNomi() }}</span></td>
                            <td class="text-end">
                                @can('hosil')
                                    <form method="POST" action="{{ route('hosil.destroy', $h) }}" onsubmit="return confirm('Yozuvni o\'chirasizmi?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="O'chirish">×</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Bu davrda hosil topshirilmagan</td></tr>
                    @endforelse
                    </tbody>
                    @if ($royxat->isNotEmpty())
                        <tfoot class="fw-bold table-light">
                            @if ($royxat->hasPages())
                                <tr><td colspan="4">Shu sahifada</td><td class="text-end">{{ $t($royxat->sum('miqdor')) }}</td>
                                    <td class="text-end">{{ number_format($royxat->sum('summa'), 0, '.', ' ') }}</td><td colspan="2"></td></tr>
                            @endif
                            <tr><td colspan="4">Jami ({{ $jami->soni }} ta yozuv)</td><td class="text-end">{{ $t($jami->miqdor) }}</td>
                                <td class="text-end">{{ number_format((float) $jami->summa, 0, '.', ' ') }}</td><td colspan="2"></td></tr>
                        </tfoot>
                    @endif
                </table>
            </div></div>
            <div class="mt-2">{{ $royxat->links() }}</div>
        </div>
    </div>
</div>
@endsection
