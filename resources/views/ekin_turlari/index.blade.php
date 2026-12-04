@extends('layout')
@section('title', 'Ekin turlari')

@section('content')
<div class="container py-4" style="max-width: 1000px">
    <h4 class="mb-1">Ekin turlari va sinflari</h4>
    <p class="text-muted small mb-3">
        Ro'yxatni super admin yuritadi. Foydalanuvchilar kontur ekini, hosil topshirish, punkt qarzi va yillik rejada faqat shu ro'yxatdan tanlaydi.
        <b>Sinflar</b> — har qatorda bitta: <code>I nav ; 9500000</code> (narx so'm/tonna, ixtiyoriy — formaga taklif sifatida qo'yiladi).
    </p>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('ekin_turlari.store') }}" class="card card-body shadow-sm mb-4">
        @csrf
        <h6>Yangi ekin turi</h6>
        <div class="row g-2">
            <div class="col-md-4"><label class="form-label small">Nomi *</label><input name="nomi" value="{{ old('nomi') }}" class="form-control" required></div>
            <div class="col-6 col-md-2"><label class="form-label small">Rang</label><input type="color" name="rang" value="{{ old('rang', '#16a34a') }}" class="form-control form-control-color w-100"></div>
            <div class="col-6 col-md-2"><label class="form-label small">Tartib</label><input type="number" name="tartib" value="{{ old('tartib', 100) }}" min="0" class="form-control"></div>
            <div class="col-md-4"><label class="form-label small">Sinflar (har qatorda bittadan)</label>
                <textarea name="sinflar" rows="3" class="form-control form-control-sm" placeholder="1-sinf ; 4200000&#10;2-sinf ; 3900000">{{ old('sinflar') }}</textarea></div>
        </div>
        <div class="mt-2"><button class="btn btn-success">Qo'shish</button></div>
    </form>

    @foreach ($ekinlar as $e)
        <div class="card shadow-sm mb-2 @if(! $e->faol) opacity-75 @endif">
            <div class="card-body py-2">
                <form method="POST" action="{{ route('ekin_turlari.update', $e) }}" class="row g-2 align-items-start">
                    @csrf @method('PUT')
                    <div class="col-md-3">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text" style="background: {{ $e->rang ?? '#ccc' }}">&nbsp;</span>
                            <input name="nomi" value="{{ $e->nomi }}" class="form-control fw-semibold" required>
                        </div>
                        <div class="small text-muted mt-1">
                            {{ $ishlatilgan[$e->id] ?? 0 }} ta yozuvda
                            @if(! $e->faol) · <span class="badge bg-secondary">faol emas</span>@endif
                        </div>
                    </div>
                    <div class="col-4 col-md-1"><input type="color" name="rang" value="{{ $e->rang ?? '#9ca3af' }}" class="form-control form-control-sm form-control-color w-100" title="Rang"></div>
                    <div class="col-4 col-md-1"><input type="number" name="tartib" value="{{ $e->tartib }}" min="0" class="form-control form-control-sm" title="Tartib"></div>
                    <div class="col-4 col-md-1 pt-1">
                        <input type="hidden" name="faol" value="0">
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="faol" value="1" id="faol{{ $e->id }}" @checked($e->faol)>
                            <label class="form-check-label small" for="faol{{ $e->id }}">faol</label></div>
                    </div>
                    <div class="col-md-4">
                        <textarea name="sinflar" rows="{{ max(2, $e->sinflar->count()) }}" class="form-control form-control-sm" placeholder="Sinflar yo'q">{{ $e->sinflar->map(fn ($s) => $s->nomi . ($s->narx ? ' ; ' . rtrim(rtrim(number_format($s->narx, 2, '.', ''), '0'), '.') : ''))->implode("\n") }}</textarea>
                    </div>
                    <div class="col-md-2 d-flex gap-1">
                        <button class="btn btn-sm btn-outline-primary flex-fill">Saqlash</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('ekin_turlari.destroy', $e) }}" class="text-end"
                      onsubmit="return confirm('{{ ($ishlatilgan[$e->id] ?? 0) > 0 ? 'Ekin yozuvlarda ishlatilgan — faolsizlantiriladi. Davom etasizmi?' : 'Ekin turini o\'chirasizmi?' }}')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-link text-danger p-0">{{ ($ishlatilgan[$e->id] ?? 0) > 0 ? 'Faolsizlantirish' : "O'chirish" }}</button>
                </form>
            </div>
        </div>
    @endforeach
</div>
@endsection
