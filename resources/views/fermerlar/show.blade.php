@extends('layout')
@section('title', $fermer->nomi)

@php($ga = fn ($v) => $v === null ? '—' : number_format((float) $v, 2, '.', ' '))

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h4 class="mb-1">{{ $fermer->nomi }}</h4>
            <div class="text-muted">STIR {{ $fermer->stir }} · {{ $fermer->tuman?->nomi }}</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('xarita', ['fermer_id' => $fermer->id]) }}" class="btn btn-success">Xaritada ko'rish</a>
            @can('fermer.tahrir')
                <a href="{{ route('fermerlar.edit', $fermer) }}" class="btn btn-outline-primary">Tahrirlash</a>
            @endcan
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow-sm"><div class="card-body">
                <dl class="mb-0">
                    <dt>Rahbar</dt><dd>{{ $fermer->rahbar ?: '—' }}</dd>
                    <dt>Telefon</dt><dd>{{ $fermer->telefon ?: '—' }}</dd>
                    <dt>Konturlar soni</dt><dd>{{ $maydonlar->count() }}</dd>
                    <dt>Hujjat bo'yicha jami</dt><dd>{{ $ga($maydonlar->sum('hujjat_maydon_ga')) }} ga</dd>
                    <dt>Xarita bo'yicha jami</dt><dd>{{ $ga($maydonlar->sum('maydon_ga')) }} ga</dd>
                    @if ($fermer->izoh)<dt>Izoh</dt><dd>{{ $fermer->izoh }}</dd>@endif
                </dl>
            </div></div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm mb-4"><div class="card-body">
                <h5>Biriktirilgan konturlar</h5>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Kontur</th><th>Massiv</th><th>Ekin</th><th class="text-end">Hujjat, ga</th><th class="text-end">Xarita, ga</th><th>Ijara oxiri</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($maydonlar as $m)
                        <tr>
                            <td>{{ $m->kontur_raqami }}</td>
                            <td>{{ $m->massiv }}</td>
                            <td>{{ $m->ekin_turi }}</td>
                            <td class="text-end">{{ $ga($m->hujjat_maydon_ga) }}</td>
                            <td class="text-end">{{ $ga($m->maydon_ga) }}</td>
                            <td>{{ $m->ijara_oxiri?->format('d.m.Y') }}</td>
                            <td class="text-end">
                                @if ($m->chizilganmi())
                                    <a href="{{ route('xarita', ['maydon' => $m->id]) }}" class="btn btn-sm btn-outline-success">Xaritada</a>
                                @else
                                    <span class="badge bg-secondary">chizilmagan</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted">Kontur biriktirilmagan</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div></div>

            <div class="card shadow-sm"><div class="card-body">
                <h5>Egalik tarixi</h5>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Kontur</th><th>Dan</th><th>Gacha</th></tr></thead>
                    <tbody>
                    @forelse ($tarix as $t)
                        <tr>
                            <td>{{ $t->maydon?->kontur_raqami ?? "o'chirilgan" }}</td>
                            <td>{{ $t->dan->format('d.m.Y') }}</td>
                            <td>{{ $t->gacha?->format('d.m.Y') ?? 'hozirgacha' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">Yo'q</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div></div>
        </div>
    </div>
</div>
@endsection
