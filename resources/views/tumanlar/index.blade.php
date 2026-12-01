@extends('layout')
@section('title', 'Tumanlar')

@section('content')
<div class="container py-4" style="max-width: 900px">
    <h4 class="mb-3">Tumanlar</h4>

    <form method="POST" action="{{ route('tumanlar.store') }}" class="card card-body shadow-sm mb-4">
        @csrf
        <div class="input-group">
            <input name="nomi" value="{{ old('nomi') }}" class="form-control @error('nomi') is-invalid @enderror" placeholder="Yangi tuman nomi, masalan: Qibray tumani">
            <button class="btn btn-success">Qo'shish</button>
            @error('nomi')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </form>

    <div class="card shadow-sm"><div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Nomi</th><th class="text-end">Fermerlar</th><th class="text-end">Konturlar</th><th class="text-end">Foydalanuvchilar</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($tumanlar as $t)
                <tr>
                    <td>
                        <form method="POST" action="{{ route('tumanlar.update', $t) }}" class="d-flex gap-2">
                            @csrf @method('PUT')
                            <input name="nomi" value="{{ $t->nomi }}" class="form-control form-control-sm">
                            <button class="btn btn-sm btn-outline-primary">Saqlash</button>
                        </form>
                    </td>
                    <td class="text-end">{{ $t->fermerlar_count }}</td>
                    <td class="text-end">{{ $t->maydonlar_count }}</td>
                    <td class="text-end">{{ $t->foydalanuvchilar_count }}</td>
                    <td class="text-end">
                        @if (! $t->fermerlar_count && ! $t->maydonlar_count && ! $t->foydalanuvchilar_count)
                            <form method="POST" action="{{ route('tumanlar.destroy', $t) }}" onsubmit="return confirm('Tumanni o\'chirasizmi?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">O'chirish</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Tumanlar hali kiritilmagan</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@endsection
