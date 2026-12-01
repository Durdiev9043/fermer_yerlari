@extends('layout')
@section('title', $fermer->exists ? 'Fermerni tahrirlash' : 'Yangi fermer')

@section('content')
<div class="container py-4" style="max-width: 720px">
    <h4>{{ $fermer->exists ? 'Fermerni tahrirlash' : 'Yangi fermer' }}</h4>

    <form method="POST" action="{{ $fermer->exists ? route('fermerlar.update', $fermer) : route('fermerlar.store') }}" class="card card-body shadow-sm">
        @csrf
        @if ($fermer->exists) @method('PUT') @endif

        @foreach ([
            ['nomi', "Fermer xo'jaligi nomi *"],
            ['stir', 'STIR (9 raqam) *'],
            ['rahbar', 'Rahbar F.I.Sh.'],
            ['telefon', 'Telefon'],
        ] as [$maydon, $nom])
            <div class="mb-3">
                <label class="form-label">{{ $nom }}</label>
                <input name="{{ $maydon }}" value="{{ old($maydon, $fermer->$maydon) }}"
                       class="form-control @error($maydon) is-invalid @enderror">
                @error($maydon)<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endforeach

        <div class="mb-3">
            <label class="form-label">Tuman *</label>
            <select name="tuman_id" class="form-select @error('tuman_id') is-invalid @enderror">
                @if ($tumanlar->count() > 1)<option value="">— tanlang —</option>@endif
                @foreach ($tumanlar as $t)
                    <option value="{{ $t->id }}" @selected(old('tuman_id', $fermer->tuman_id) == $t->id)>{{ $t->nomi }}</option>
                @endforeach
            </select>
            @error('tuman_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label class="form-label">Izoh</label>
            <textarea name="izoh" rows="3" class="form-control">{{ old('izoh', $fermer->izoh) }}</textarea>
        </div>

        <div class="d-flex gap-2">
            <button class="btn btn-success">Saqlash</button>
            <a href="{{ $fermer->exists ? route('fermerlar.show', $fermer) : route('fermerlar.index') }}" class="btn btn-secondary">Bekor qilish</a>
        </div>
    </form>

    @if ($fermer->exists)
        @can('ochirish')
            <form method="POST" action="{{ route('fermerlar.destroy', $fermer) }}" class="mt-3"
                  onsubmit="return confirm('Fermerni butunlay o\'chirasizmi?')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger btn-sm">Fermerni o'chirish</button>
            </form>
        @endcan
    @endif
</div>
@endsection
