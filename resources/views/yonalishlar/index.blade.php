@extends('layout')
@section('title', "Fermer yo'nalishlari")

@section('content')
<div class="container py-4" style="max-width: 860px">
    <h4 class="mb-1">Fermer yo'nalishlari</h4>
    <p class="text-muted small">Ro'yxatni faqat super admin yuritadi. Fermerga bir nechta yo'nalish fermer formasida belgilanadi.</p>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('yonalishlar.store') }}" class="card card-body shadow-sm mb-4">
        @csrf
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small">Yo'nalish nomi *</label>
                <input name="nomi" value="{{ old('nomi') }}" list="namuna" class="form-control" placeholder="masalan: Paxtachilik" required>
                <datalist id="namuna">
                    @foreach (['Paxtachilik', "G'allachilik", "Bog'dorchilik", 'Uzumchilik', 'Sabzavotchilik', 'Polizchilik', 'Chorvachilik', 'Parrandachilik', 'Baliqchilik', 'Asalarichilik', 'Pillachilik', 'Ko\'p tarmoqli'] as $n)
                        <option value="{{ $n }}"></option>
                    @endforeach
                </datalist>
            </div>
            <div class="col-4 col-md-2">
                <label class="form-label small">Tartib</label>
                <input type="number" name="tartib" value="{{ old('tartib', 0) }}" min="0" class="form-control">
            </div>
            <div class="col-8 col-md-3">
                <label class="form-label small">Izoh</label>
                <input name="izoh" value="{{ old('izoh') }}" class="form-control">
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-success">Qo'shish</button></div>
        </div>
    </form>

    <div class="card shadow-sm"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Yo'nalish</th><th class="text-end">Fermerlar</th><th></th></tr></thead>
            <tbody>
            @forelse ($yonalishlar as $y)
                <tr>
                    <td>
                        <form method="POST" action="{{ route('yonalishlar.update', $y) }}" class="row g-1 align-items-center">
                            @csrf @method('PUT')
                            <div class="col-md-5"><input name="nomi" value="{{ $y->nomi }}" class="form-control form-control-sm" required></div>
                            <div class="col-3 col-md-2"><input type="number" name="tartib" value="{{ $y->tartib }}" min="0" class="form-control form-control-sm" title="Tartib"></div>
                            <div class="col-7 col-md-4"><input name="izoh" value="{{ $y->izoh }}" class="form-control form-control-sm" placeholder="Izoh"></div>
                            <div class="col-2 col-md-1"><button class="btn btn-sm btn-outline-primary w-100" title="Saqlash">✓</button></div>
                        </form>
                    </td>
                    <td class="text-end"><a href="{{ route('fermerlar.index', ['yonalish_id' => $y->id]) }}">{{ $y->fermerlar_count }}</a></td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('yonalishlar.destroy', $y) }}" onsubmit="return confirm('Yo\'nalishni o\'chirasizmi? Fermerlardan ham olib tashlanadi.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">×</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-center text-muted py-4">Yo'nalishlar kiritilmagan</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@endsection
