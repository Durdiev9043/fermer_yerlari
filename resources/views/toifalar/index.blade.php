@extends('layout')
@section('title', 'Fermer toifalari')

@section('content')
<div class="container py-4" style="max-width: 900px">
    <h4 class="mb-1">Fermer toifalari</h4>
    <p class="text-muted small">
        Toifalarni tuman operatori o'z tumani uchun yuritadi. Fermerga toifani fermer formasida tuman rahbari yoki operatori belgilaydi.
        @if (auth()->user()->superAdminmi()) Super admin "Umumiy" toifa ham kirita oladi — u barcha tumanlarda ko'rinadi. @endif
    </p>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('toifalar.store') }}" class="card card-body shadow-sm mb-4">
        @csrf
        <div class="row g-2 align-items-end">
            @if (auth()->user()->kopTumanlimi())
                <div class="col-md-12">
                    <label class="form-label small">Tuman</label>
                    <select name="tuman_id" class="form-select">
                        @if (auth()->user()->superAdminmi())<option value="">Umumiy (barcha tumanlar)</option>@endif
                        @foreach ($tumanlar as $t)
                            <option value="{{ $t->id }}" @selected(old('tuman_id') == $t->id)>{{ $t->nomi }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-md-4">
                <label class="form-label small">Toifa nomi *</label>
                <input name="nomi" value="{{ old('nomi') }}" class="form-control" placeholder="masalan: A toifa, Ilg'or, Klaster" required>
            </div>
            <div class="col-4 col-md-2">
                <label class="form-label small">Rang</label>
                <input type="color" name="rang" value="{{ old('rang', '#198754') }}" class="form-control form-control-color w-100">
            </div>
            <div class="col-8 col-md-1">
                <label class="form-label small">Tartib</label>
                <input type="number" name="tartib" value="{{ old('tartib', 0) }}" min="0" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Izoh</label>
                <input name="izoh" value="{{ old('izoh') }}" class="form-control">
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-success">Qo'shish</button></div>
        </div>
    </form>

    <div class="card shadow-sm"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Toifa</th><th class="text-end">Fermerlar</th><th></th></tr></thead>
            <tbody>
            @forelse ($toifalar as $t)
                @php($mumkin = auth()->user()->tumanRuxsati($t->tuman_id))
                <tr>
                    <td>
                        <div class="small text-muted mb-1">{{ $t->tuman?->nomi ?? 'Umumiy (barcha tumanlar)' }}</div>
                        @if ($mumkin)
                            <form method="POST" action="{{ route('toifalar.update', $t) }}" class="row g-1 align-items-center">
                                @csrf @method('PUT')
                                <div class="col-md-4"><input name="nomi" value="{{ $t->nomi }}" class="form-control form-control-sm" required></div>
                                <div class="col-3 col-md-2"><input type="color" name="rang" value="{{ $t->rang }}" class="form-control form-control-sm form-control-color w-100"></div>
                                <div class="col-3 col-md-1"><input type="number" name="tartib" value="{{ $t->tartib }}" min="0" class="form-control form-control-sm" title="Tartib"></div>
                                <div class="col-md-4"><input name="izoh" value="{{ $t->izoh }}" class="form-control form-control-sm" placeholder="Izoh"></div>
                                <div class="col-md-1"><button class="btn btn-sm btn-outline-primary w-100" title="Saqlash">✓</button></div>
                            </form>
                        @endif
                        <span class="badge mt-1" style="background: {{ $t->rang }}; color: {{ $t->matnRangi() }}">{{ $t->nomi }}</span>
                        @if (! $mumkin && $t->izoh)<span class="small text-muted">{{ $t->izoh }}</span>@endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('fermerlar.index', ['toifa_id' => $t->id]) }}">{{ $t->fermerlar_count }}</a>
                    </td>
                    <td class="text-end">
                        @if ($mumkin)
                            <form method="POST" action="{{ route('toifalar.destroy', $t) }}"
                                  onsubmit="return confirm('Toifani o\'chirasizmi?{{ $t->fermerlar_count ? ' ' . $t->fermerlar_count . ' ta fermer toifasiz qoladi.' : '' }}')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">×</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-center text-muted py-4">Toifalar kiritilmagan</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@endsection
