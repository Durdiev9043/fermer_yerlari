@extends('layout')
@section('title', 'Fermerlar')

@section('content')
<div class="container-fluid py-4 px-lg-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Fermerlar <small class="text-muted fs-6">({{ $fermerlar->total() }})</small></h4>
        @can('fermer.tahrir')
            <a href="{{ route('fermerlar.create') }}" class="btn btn-success">+ Yangi fermer</a>
        @endcan
    </div>

    <form class="row g-2 mb-3">
        <div class="col-md-5"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Nomi, STIR yoki rahbar"></div>
        @if ($tumanlar->count() > 1)
            <div class="col-md-4">
                <select name="tuman_id" class="form-select">
                    <option value="">Barcha tumanlar</option>
                    @foreach ($tumanlar as $t)
                        <option value="{{ $t->id }}" @selected(request('tuman_id') == $t->id)>{{ $t->nomi }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-md-3"><button class="btn btn-outline-secondary w-100">Qidirish</button></div>
    </form>

    <div class="card shadow-sm"><div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Nomi</th><th>STIR</th><th>Rahbar</th><th>Telefon</th><th>Tuman</th>
                    <th class="text-end">Konturlar</th><th class="text-end">Hujjat, ga</th><th class="text-end">Xarita, ga</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($fermerlar as $f)
                <tr>
                    <td><a href="{{ route('fermerlar.show', $f) }}">{{ $f->nomi }}</a></td>
                    <td>{{ $f->stir }}</td>
                    <td>{{ $f->rahbar }}</td>
                    <td>{{ $f->telefon }}</td>
                    <td>{{ $f->tuman?->nomi }}</td>
                    <td class="text-end">{{ $f->maydonlar_count }}</td>
                    <td class="text-end">{{ number_format((float) $f->maydonlar_sum_hujjat_maydon_ga, 2, '.', ' ') }}</td>
                    <td class="text-end">{{ number_format((float) $f->maydonlar_sum_maydon_ga, 2, '.', ' ') }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('xarita', ['fermer_id' => $f->id]) }}" class="btn btn-sm btn-outline-success">Xaritada</a>
                        @can('fermer.tahrir')
                            <a href="{{ route('fermerlar.edit', $f) }}" class="btn btn-sm btn-outline-primary">Tahrirlash</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">Fermerlar topilmadi</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>

    <div class="mt-3">{{ $fermerlar->links() }}</div>
</div>
@endsection
