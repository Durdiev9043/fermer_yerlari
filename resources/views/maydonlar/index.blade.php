@extends('layout')
@section('title', 'Konturlar')

@php($ga = fn ($v) => $v === null ? '—' : number_format((float) $v, 2, '.', ' '))

@section('content')
<div class="container-fluid py-4 px-lg-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h4 class="mb-0">Konturlar <small class="text-muted fs-6">({{ $maydonlar->total() }})</small></h4>
        <div class="d-flex gap-2">
            <a href="{{ route('maydonlar.eksport', request()->query()) }}" class="btn btn-outline-secondary">Excel (CSV) yuklab olish</a>
            @can('maydon.tahrir')
                <a href="{{ route('maydonlar.create', ['tuman_id' => request('tuman_id')]) }}" class="btn btn-success">+ Kontur qo'shish</a>
            @endcan
        </div>
    </div>

    <form class="row g-2 mb-3">
        <div class="col-md-2"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Kontur raqami / massiv"></div>
        @if ($tumanlar->count() > 1)
            <div class="col-md-2">
                <select name="tuman_id" class="form-select">
                    <option value="">Barcha tumanlar</option>
                    @foreach ($tumanlar as $t)
                        <option value="{{ $t->id }}" @selected(request('tuman_id') == $t->id)>{{ $t->nomi }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-md-3">
            <select name="fermer_id" class="form-select">
                <option value="">Barcha fermerlar</option>
                @foreach ($fermerlar as $f)
                    <option value="{{ $f->id }}" @selected(request('fermer_id') == $f->id)>{{ $f->nomi }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="holat" class="form-select">
                @foreach ([
                    '' => 'Barcha holatlar',
                    'chizilgan' => 'Xaritada chizilgan',
                    'chizilmagan' => 'Chizilmagan',
                    'biriktirilmagan' => 'Fermerga biriktirilmagan',
                    'farq' => 'Hujjat va xarita farqi > 5%',
                    'tugayotgan' => 'Ijarasi 60 kunda tugaydi',
                ] as $k => $v)
                    <option value="{{ $k }}" @selected(request('holat') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1"><input name="ekin_turi" value="{{ request('ekin_turi') }}" class="form-control" placeholder="Ekin"></div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-outline-secondary flex-fill">Filtr</button>
            <a href="{{ route('maydonlar.index') }}" class="btn btn-outline-light text-secondary border">×</a>
        </div>
    </form>

    <div class="card shadow-sm"><div class="table-responsive">
        <table class="table table-hover table-sm mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kontur</th><th>Tuman</th><th>Massiv</th><th>Fermer</th><th>Ekin</th>
                    <th class="text-end">Hujjat, ga</th><th class="text-end">Xarita, ga</th><th class="text-end">Farq</th>
                    <th>Ijara oxiri</th><th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($maydonlar as $m)
                @php($farq = ($m->maydon_ga !== null && $m->hujjat_maydon_ga !== null) ? $m->maydon_ga - $m->hujjat_maydon_ga : null)
                <tr>
                    <td class="fw-semibold">{{ $m->kontur_raqami }}</td>
                    <td>{{ $m->tuman?->nomi }}</td>
                    <td>{{ $m->massiv }}</td>
                    <td>
                        @if ($m->fermer)
                            <a href="{{ route('fermerlar.show', $m->fermer_id) }}">{{ $m->fermer->nomi }}</a>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>{{ $m->ekin_turi }}</td>
                    <td class="text-end">{{ $ga($m->hujjat_maydon_ga) }}</td>
                    <td class="text-end">{{ $ga($m->maydon_ga) }}</td>
                    <td class="text-end @if($farq !== null && abs($farq) > max(0.1, $m->hujjat_maydon_ga * 0.05)) text-danger fw-semibold @endif">
                        {{ $farq === null ? '' : ($farq > 0 ? '+' : '') . number_format($farq, 2, '.', ' ') }}
                    </td>
                    <td>{{ $m->ijara_oxiri?->format('d.m.Y') }}</td>
                    <td class="text-end text-nowrap">
                        @if ($m->chizilganmi())
                            <a href="{{ route('xarita', ['maydon' => $m->id]) }}" class="btn btn-sm btn-outline-success">Xaritada</a>
                        @else
                            @can('maydon.tahrir')
                                <a href="{{ route('xarita', ['chizish' => $m->id]) }}" class="btn btn-sm btn-warning">Chizish</a>
                            @else
                                <span class="badge bg-secondary">chizilmagan</span>
                            @endcan
                        @endif
                        @can('maydon.tahrir')
                            <a href="{{ route('maydonlar.edit', $m) }}" class="btn btn-sm btn-outline-primary">Tahrirlash</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="text-center text-muted py-4">Konturlar topilmadi</td></tr>
            @endforelse
            </tbody>
            @if ($maydonlar->isNotEmpty())
                <tfoot class="fw-bold table-light">
                    <tr>
                        <td colspan="5">Jami{{ $maydonlar->hasPages() ? ' (shu sahifada ' . $maydonlar->count() . ' ta, hammasi ' . $maydonlar->total() . ' ta)' : ' (' . $maydonlar->count() . ' ta kontur)' }}</td>
                        <td class="text-end">{{ $ga($maydonlar->sum('hujjat_maydon_ga')) }}</td>
                        <td class="text-end">{{ $ga($maydonlar->sum('maydon_ga')) }}</td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div></div>

    <div class="mt-3">{{ $maydonlar->links() }}</div>
</div>
@endsection
