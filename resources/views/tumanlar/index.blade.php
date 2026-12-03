@extends('layout')
@section('title', 'Hududlar')

@section('content')
<div class="container py-4">
    <h4 class="mb-3">Hududlar: viloyatlar va tumanlar</h4>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row g-4">
        {{-- ===== Viloyatlar ===== --}}
        <div class="col-lg-5">
            <div class="card shadow-sm"><div class="card-body">
                <h5>Viloyatlar</h5>
                <form method="POST" action="{{ route('viloyatlar.store') }}" class="input-group mb-3">
                    @csrf
                    <input name="nomi" class="form-control" placeholder="Yangi viloyat, masalan: Toshkent viloyati" required>
                    <button class="btn btn-success">Qo'shish</button>
                </form>

                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Nomi</th><th class="text-end" title="Tumanlar">Tum.</th><th class="text-end" title="Foydalanuvchilar">Foyd.</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($viloyatlar as $v)
                        <tr>
                            <td>
                                <form method="POST" action="{{ route('viloyatlar.update', $v) }}" class="d-flex gap-1">
                                    @csrf @method('PUT')
                                    <input name="nomi" value="{{ $v->nomi }}" class="form-control form-control-sm">
                                    <button class="btn btn-sm btn-outline-primary" title="Saqlash">✓</button>
                                </form>
                            </td>
                            <td class="text-end">{{ $v->tumanlar_count }}</td>
                            <td class="text-end">{{ $v->foydalanuvchilar_count }}</td>
                            <td class="text-end">
                                @if (! $v->tumanlar_count && ! $v->foydalanuvchilar_count)
                                    <form method="POST" action="{{ route('viloyatlar.destroy', $v) }}" onsubmit="return confirm('Viloyatni o\'chirasizmi?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">×</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">
                            Viloyatlar kiritilmagan. Barcha viloyatlarni bir yo'la qo'shish uchun serverda:
                            <code>php artisan db:seed --class=ViloyatSeeder</code>
                        </td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div></div>
        </div>

        {{-- ===== Tumanlar ===== --}}
        <div class="col-lg-7">
            <div class="card shadow-sm"><div class="card-body">
                <h5>Tumanlar</h5>
                <form method="POST" action="{{ route('tumanlar.store') }}" class="row g-2 mb-3">
                    @csrf
                    <div class="col-md-5">
                        <select name="viloyat_id" class="form-select" required>
                            <option value="">— viloyat —</option>
                            @foreach ($viloyatlar as $v)
                                <option value="{{ $v->id }}" @selected(old('viloyat_id') == $v->id)>{{ $v->nomi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5"><input name="nomi" value="{{ old('nomi') }}" class="form-control" placeholder="Tuman nomi" required></div>
                    <div class="col-md-2 d-grid"><button class="btn btn-success">Qo'shish</button></div>
                </form>

                @if ($tumanlar->whereNull('viloyat_id')->isNotEmpty())
                    <div class="alert alert-warning py-2 small">
                        {{ $tumanlar->whereNull('viloyat_id')->count() }} ta tuman viloyatga biriktirilmagan.
                        Viloyat foydalanuvchilari bu tumanlarni ko'rmaydi — viloyatini tanlab, saqlang.
                    </div>
                @endif

                <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Viloyat va nomi</th><th class="text-end">Fermer</th><th class="text-end">Kontur</th><th class="text-end">Foyd.</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($tumanlar as $t)
                        <tr class="{{ $t->viloyat_id ? '' : 'table-warning' }}">
                            <td>
                                <form method="POST" action="{{ route('tumanlar.update', $t) }}" class="d-flex gap-1">
                                    @csrf @method('PUT')
                                    <select name="viloyat_id" class="form-select form-select-sm" style="max-width: 45%" required>
                                        <option value="">— viloyat —</option>
                                        @foreach ($viloyatlar as $v)
                                            <option value="{{ $v->id }}" @selected($t->viloyat_id == $v->id)>{{ $v->nomi }}</option>
                                        @endforeach
                                    </select>
                                    <input name="nomi" value="{{ $t->nomi }}" class="form-control form-control-sm">
                                    <button class="btn btn-sm btn-outline-primary" title="Saqlash">✓</button>
                                </form>
                            </td>
                            <td class="text-end">{{ $t->fermerlar_count }}</td>
                            <td class="text-end">{{ $t->maydonlar_count }}</td>
                            <td class="text-end">{{ $t->foydalanuvchilar_count }}</td>
                            <td class="text-end">
                                @if (! $t->fermerlar_count && ! $t->maydonlar_count && ! $t->foydalanuvchilar_count)
                                    <form method="POST" action="{{ route('tumanlar.destroy', $t) }}" onsubmit="return confirm('Tumanni o\'chirasizmi?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">×</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Tumanlar kiritilmagan</td></tr>
                    @endforelse
                    </tbody>
                </table>
                </div>
            </div></div>
        </div>
    </div>
</div>
@endsection
