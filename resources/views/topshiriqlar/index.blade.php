@extends('layout')
@section('title', 'Topshiriqlar')

@section('content')
<div class="container-fluid py-4 px-lg-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Og'zaki topshiriqlar <small class="text-muted fs-6">({{ $topshiriqlar->total() }})</small></h4>
    </div>

    <ul class="nav nav-pills mb-3">
        @foreach (['faol' => 'Bajarilmagan', 'muddati_otgan' => "Muddati o'tgan", 'bajarilgan' => 'Bajarilgan', 'hammasi' => 'Hammasi'] as $k => $v)
            <li class="nav-item">
                <a class="nav-link @if($holat === $k) active @endif" href="{{ route('topshiriqlar.index', array_merge(request()->except('page'), ['holat' => $k])) }}">{{ $v }}</a>
            </li>
        @endforeach
    </ul>

    <form class="row g-2 mb-3">
        <input type="hidden" name="holat" value="{{ $holat }}">
        <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Matn yoki kim bergan"></div>
        @if ($tumanlar->count() > 1)
            <div class="col-md-3">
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
        <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filtr</button></div>
    </form>

    <div class="card shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Fermer</th><th>Topshiriq</th><th>Kim bergan</th><th>Berilgan</th><th>Muddat</th><th>Holat</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($topshiriqlar as $t)
                <tr class="@if($t->holat() === 'muddati_otgan') table-danger @endif">
                    <td>
                        @if ($t->fermer)
                            <a href="{{ route('fermerlar.show', $t->fermer) }}#topshiriqlar">{{ $t->fermer->nomi }}</a>
                            <div class="small text-muted">{{ $t->fermer->tuman?->nomi }}@if($t->fermer->telefon) · {{ $t->fermer->telefon }}@endif</div>
                        @endif
                    </td>
                    <td style="max-width: 420px">
                        {{ $t->matn }}
                        @if ($t->natija)<div class="small text-muted">Natija: {{ $t->natija }}</div>@endif
                    </td>
                    <td class="small">{{ $t->beruvchi }}</td>
                    <td class="small text-nowrap">{{ $t->berilgan_sana->format('d.m.Y') }}</td>
                    <td class="small text-nowrap">{{ $t->muddat?->format('d.m.Y') ?? '—' }}</td>
                    <td><span class="badge bg-{{ $t->holatRangi() }}">{{ $t->holatNomi() }}</span></td>
                    <td class="text-end text-nowrap">
                        @can('fermer.tahrir')
                            <form method="POST" action="{{ route('topshiriqlar.holat', $t) }}" class="d-inline"
                                  @unless($t->bajarildi) onsubmit="const n = prompt('Natija (ixtiyoriy):', ''); if (n === null) return false; this.natija.value = n;" @endunless>
                                @csrf
                                <input type="hidden" name="bajarildi" value="{{ $t->bajarildi ? 0 : 1 }}">
                                <input type="hidden" name="natija" value="">
                                <button class="btn btn-sm {{ $t->bajarildi ? 'btn-outline-secondary' : 'btn-success' }}">{{ $t->bajarildi ? 'Qayta ochish' : 'Bajarildi' }}</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Topshiriqlar yo'q</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>

    <div class="mt-3">{{ $topshiriqlar->links() }}</div>
    <p class="small text-muted mt-2">Yangi topshiriq fermer kartochkasidan qo'shiladi: Fermerlar → fermer nomi → "Og'zaki topshiriqlar".</p>
</div>
@endsection
