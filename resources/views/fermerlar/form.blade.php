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
            ['telefon', 'Rahbar telefoni'],
        ] as [$maydon, $nom])
            <div class="mb-3">
                <label class="form-label">{{ $nom }}</label>
                <input name="{{ $maydon }}" value="{{ old($maydon, $fermer->$maydon) }}"
                       class="form-control @error($maydon) is-invalid @enderror">
                @error($maydon)<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endforeach

        <div class="mb-3">
            <label class="form-label">Toifa</label>
            @can('toifa.belgilash')
                <select name="toifa_id" id="toifa" class="form-select @error('toifa_id') is-invalid @enderror">
                    <option value="">— toifasiz —</option>
                    @foreach ($toifalar as $t)
                        <option value="{{ $t->id }}" data-tuman="{{ $t->tuman_id }}" @selected(old('toifa_id', $fermer->toifa_id) == $t->id)>{{ $t->nomi }}</option>
                    @endforeach
                </select>
                @error('toifa_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @if ($toifalar->isEmpty())
                    <div class="form-text">Toifalar hali kiritilmagan (ro'yxatni tuman operatori "Toifalar" bo'limida yuritadi).</div>
                @endif
            @else
                <input class="form-control" value="{{ $fermer->toifa?->nomi ?? '— toifasiz —' }}" disabled>
                <div class="form-text">Toifani tuman rahbari yoki tuman operatori belgilaydi.</div>
            @endcan
        </div>

        <div class="mb-3">
            <label class="form-label">Yo'nalishlari</label>
            @php($tanlangan = collect(old('yonalishlar', $fermer->exists ? $fermer->yonalishlar->pluck('id')->all() : []))->map(fn ($v) => (int) $v)->all())
            @if ($yonalishlar->isEmpty())
                <div class="form-text">Yo'nalishlar hali kiritilmagan (ro'yxatni super admin "Yo'nalishlar" bo'limida yuritadi).</div>
            @else
                <div class="border rounded p-2 @error('yonalishlar') border-danger @enderror">
                    <div class="row">
                        @foreach ($yonalishlar as $y)
                            <div class="col-6 col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="yonalishlar[]" value="{{ $y->id }}" id="yon{{ $y->id }}"
                                           @checked(in_array($y->id, $tanlangan, true))>
                                    <label class="form-check-label" for="yon{{ $y->id }}">{{ $y->nomi }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @error('yonalishlar')<div class="text-danger small">{{ $message }}</div>@enderror
            @endif
        </div>

        <div class="row g-2 mb-3">
            <div class="col-md-7">
                <label class="form-label">Soliq qarzi, so'm</label>
                <input name="soliq_qarzi" inputmode="decimal" placeholder="0"
                       value="{{ old('soliq_qarzi', $fermer->soliq_qarzi !== null ? number_format($fermer->soliq_qarzi, 0, '.', ' ') : '') }}"
                       class="form-control @error('soliq_qarzi') is-invalid @enderror">
                @error('soliq_qarzi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Qarz yo'q bo'lsa — 0 yoki bo'sh qoldiring.</div>
            </div>
            <div class="col-md-5">
                <label class="form-label">Qaysi sanadagi ma'lumot</label>
                <input type="date" name="soliq_qarzi_sana" value="{{ old('soliq_qarzi_sana', $fermer->soliq_qarzi_sana?->format('Y-m-d')) }}" class="form-control">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Tuman *</label>
            <select name="tuman_id" id="tuman" class="form-select @error('tuman_id') is-invalid @enderror">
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

@push('scripts')
<script>
// Toifalar ro'yxatida faqat tanlangan tuman toifalari va umumiy toifalar ko'rinadi
(function () {
    const tuman = document.getElementById('tuman'), toifa = document.getElementById('toifa');
    if (!tuman || !toifa) return;
    function filtrla() {
        for (const o of toifa.options) {
            if (!o.value) continue;
            const mos = !o.dataset.tuman || o.dataset.tuman === tuman.value;
            o.hidden = !mos;
            if (!mos && o.selected) toifa.value = '';
        }
    }
    tuman.addEventListener('change', filtrla);
    filtrla();
})();
</script>
@endpush
