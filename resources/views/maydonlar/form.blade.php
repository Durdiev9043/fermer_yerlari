@extends('layout')
@section('title', $maydon->exists ? 'Kontur ' . $maydon->kontur_raqami : 'Yangi kontur')

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-6">
            <h4>{{ $maydon->exists ? 'Kontur: ' . $maydon->kontur_raqami : 'Yangi kontur (hujjat bo\'yicha)' }}</h4>
            @if ($maydon->exists)
                <p class="mb-3">
                    @if ($maydon->chizilganmi())
                        <span class="badge bg-success">Xaritada chizilgan — {{ number_format($maydon->maydon_ga, 4, '.', ' ') }} ga</span>
                        <a href="{{ route('xarita', ['maydon' => $maydon->id]) }}" class="ms-2">Xaritada ko'rish</a>
                    @else
                        <span class="badge bg-secondary">Chizilmagan</span>
                        <a href="{{ route('xarita', ['chizish' => $maydon->id]) }}" class="ms-2">Xaritada chizish</a>
                    @endif
                </p>
            @endif

            <form method="POST" action="{{ $maydon->exists ? route('maydonlar.update', $maydon) : route('maydonlar.store') }}" class="card card-body shadow-sm">
                @csrf
                @if ($maydon->exists) @method('PUT') @endif

                <div class="row g-2 mb-3">
                    <div class="col-md-5">
                        <label class="form-label">Kontur raqami *</label>
                        <input name="kontur_raqami" value="{{ old('kontur_raqami', $maydon->kontur_raqami) }}" class="form-control @error('kontur_raqami') is-invalid @enderror">
                        @error('kontur_raqami')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-7">
                        <label class="form-label">Tuman *</label>
                        <select name="tuman_id" id="tuman" class="form-select @error('tuman_id') is-invalid @enderror">
                            @if ($tumanlar->count() > 1)<option value="">— tanlang —</option>@endif
                            @foreach ($tumanlar as $t)
                                <option value="{{ $t->id }}" @selected(old('tuman_id', $maydon->tuman_id) == $t->id)>{{ $t->nomi }}</option>
                            @endforeach
                        </select>
                        @error('tuman_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Massiv / MFY</label>
                    <input name="massiv" value="{{ old('massiv', $maydon->massiv) }}" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Fermer</label>
                    <select name="fermer_id" id="fermer" class="form-select @error('fermer_id') is-invalid @enderror">
                        <option value="">— Biriktirilmagan —</option>
                        @foreach ($fermerlar as $f)
                            <option value="{{ $f->id }}" data-tuman="{{ $f->tuman_id }}" @selected(old('fermer_id', $maydon->fermer_id) == $f->id)>{{ $f->nomi }} ({{ $f->stir }})</option>
                        @endforeach
                    </select>
                    @error('fermer_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Ekin turi</label>
                        <input name="ekin_turi" list="ekinlar" value="{{ old('ekin_turi', $maydon->ekin_turi) }}" class="form-control">
                        @include('maydonlar._ekinlar')
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Hujjat bo'yicha maydon, ga</label>
                        <input name="hujjat_maydon_ga" type="number" step="0.0001" min="0" value="{{ old('hujjat_maydon_ga', $maydon->hujjat_maydon_ga) }}" class="form-control @error('hujjat_maydon_ga') is-invalid @enderror">
                        @error('hujjat_maydon_ga')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col">
                        <label class="form-label">Ijara boshi</label>
                        <input type="date" name="ijara_boshi" value="{{ old('ijara_boshi', $maydon->ijara_boshi?->format('Y-m-d')) }}" class="form-control">
                    </div>
                    <div class="col">
                        <label class="form-label">Ijara oxiri</label>
                        <input type="date" name="ijara_oxiri" value="{{ old('ijara_oxiri', $maydon->ijara_oxiri?->format('Y-m-d')) }}" class="form-control @error('ijara_oxiri') is-invalid @enderror">
                        @error('ijara_oxiri')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Izoh</label>
                    <textarea name="izoh" rows="2" class="form-control">{{ old('izoh', $maydon->izoh) }}</textarea>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <button class="btn btn-success">Saqlash</button>
                    @unless ($maydon->exists)
                        <button name="xaritada_chizish" value="1" class="btn btn-outline-success">Saqlash va xaritada chizish</button>
                    @endunless
                    <a href="{{ route('maydonlar.index') }}" class="btn btn-secondary">Bekor qilish</a>
                </div>
            </form>

            @if ($maydon->exists)
                @can('ochirish')
                    <form method="POST" action="{{ route('maydonlar.destroy', $maydon) }}" class="mt-3"
                          onsubmit="return confirm('Konturni butunlay o\'chirasizmi? Tarixi ham o\'chadi.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm">Konturni butunlay o'chirish</button>
                    </form>
                @endcan
            @endif
        </div>

        @if ($maydon->exists)
            <div class="col-lg-6">
                <div class="card shadow-sm mb-4"><div class="card-body">
                    <h5>Egalik tarixi</h5>
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Fermer</th><th>Dan</th><th>Gacha</th><th>Kiritgan</th></tr></thead>
                        <tbody>
                        @forelse ($tarix as $t)
                            <tr>
                                <td>{{ $t->fermer?->nomi ?? "o'chirilgan" }}</td>
                                <td>{{ $t->dan->format('d.m.Y') }}</td>
                                <td>{{ $t->gacha?->format('d.m.Y') ?? 'hozirgacha' }}</td>
                                <td class="small text-muted">{{ $t->user?->name }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">Yo'q</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div></div>

                @if ($amallar->isNotEmpty())
                    <div class="card shadow-sm"><div class="card-body">
                        <h5>O'zgarishlar</h5>
                        @include('jurnal._royxat', ['amallar' => $amallar, 'qisqa' => true])
                    </div></div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
// Fermerlar ro'yxatini tanlangan tuman bo'yicha filtrlash
(function () {
    const tuman = document.getElementById('tuman'), fermer = document.getElementById('fermer');
    function filtrla() {
        for (const o of fermer.options) {
            if (!o.value) continue;
            const mos = !tuman.value || o.dataset.tuman === tuman.value;
            o.hidden = !mos;
            if (!mos && o.selected) fermer.value = '';
        }
    }
    tuman.addEventListener('change', filtrla);
    filtrla();
})();
</script>
@endpush
