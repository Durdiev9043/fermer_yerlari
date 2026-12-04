@extends('layout')
@section('title', 'Qabul punktlari')

@section('content')
<div class="container py-4">
    <h4 class="mb-1">Hosil qabul punktlari</h4>
    <p class="text-muted small">Tuman operatori o'z tumani punktlarini yuritadi. Fermerlar hosilni shu punktlarga topshiradi va punktdan qarz oladi.</p>

    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('punktlar.store') }}" class="card card-body shadow-sm mb-4">
        @csrf
        <div class="row g-2 align-items-end">
            @if (auth()->user()->kopTumanlimi())
                <div class="col-md-3"><label class="form-label small">Tuman *</label>
                    <select name="tuman_id" class="form-select" required><option value="">— tanlang —</option>
                        @foreach ($tumanlar as $t)<option value="{{ $t->id }}" @selected(old('tuman_id') == $t->id)>{{ $t->nomi }}</option>@endforeach
                    </select></div>
            @endif
            <div class="col-md-3"><label class="form-label small">Nomi *</label><input name="nomi" value="{{ old('nomi') }}" class="form-control" required></div>
            <div class="col-md-2"><label class="form-label small">Turi</label>
                <input name="turi" list="punkt-turlari" value="{{ old('turi') }}" class="form-control">
                <datalist id="punkt-turlari">@foreach (\App\Models\QabulPunkti::TURLAR as $tur)<option value="{{ $tur }}"></option>@endforeach</datalist></div>
            <div class="col-md-2"><label class="form-label small">Telefon</label><input name="telefon" value="{{ old('telefon') }}" class="form-control"></div>
            <div class="col-md-2 d-grid"><button class="btn btn-success">Qo'shish</button></div>
            <div class="col-12"><input name="manzil" value="{{ old('manzil') }}" class="form-control form-control-sm" placeholder="Manzil"></div>
        </div>
    </form>

    <div class="card shadow-sm"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Punkt</th><th class="text-end">Topshirishlar</th><th class="text-end">Qarz yozuvlari</th><th></th></tr></thead>
            <tbody>
            @forelse ($punktlar as $p)
                <tr>
                    <td>
                        <div class="small text-muted">{{ $p->tuman?->nomi }}</div>
                        <form method="POST" action="{{ route('punktlar.update', $p) }}" class="row g-1">
                            @csrf @method('PUT')
                            <div class="col-md-4"><input name="nomi" value="{{ $p->nomi }}" class="form-control form-control-sm" required></div>
                            <div class="col-md-3"><input name="turi" list="punkt-turlari" value="{{ $p->turi }}" class="form-control form-control-sm" placeholder="Turi"></div>
                            <div class="col-md-2"><input name="telefon" value="{{ $p->telefon }}" class="form-control form-control-sm" placeholder="Telefon"></div>
                            <div class="col-md-2"><input name="manzil" value="{{ $p->manzil }}" class="form-control form-control-sm" placeholder="Manzil"></div>
                            <div class="col-md-1"><button class="btn btn-sm btn-outline-primary w-100" title="Saqlash">✓</button></div>
                        </form>
                    </td>
                    <td class="text-end"><a href="{{ route('hosil.index', ['punkt_id' => $p->id, 'dan' => now()->startOfYear()->format('Y-m-d')]) }}">{{ $p->topshirishlar_count }}</a></td>
                    <td class="text-end">{{ $p->qarzlar_count }}</td>
                    <td class="text-end">
                        @if (! $p->topshirishlar_count && ! $p->qarzlar_count)
                            <form method="POST" action="{{ route('punktlar.destroy', $p) }}" onsubmit="return confirm('Punktni o\'chirasizmi?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">×</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Punktlar kiritilmagan</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@endsection
