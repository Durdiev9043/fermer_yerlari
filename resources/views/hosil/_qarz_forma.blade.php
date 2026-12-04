{{-- Punkt qarz berdi: pulda yoki hosil hisobida (ekin + sinflar bo'yicha tonna va narx) --}}
<form method="POST" action="{{ route('punkt_qarzi.store', $fermer) }}" class="border rounded p-2 bg-light mt-2">
    @csrf
    <div class="row g-2">
        <div class="col-md-4">
            <label class="small text-muted">Punkt *</label>
            <select name="punkt_id" class="form-select form-select-sm" required>
                @if ($punktlar->count() > 1)<option value="">— tanlang —</option>@endif
                @foreach ($punktlar as $p)<option value="{{ $p->id }}" @selected(old('punkt_id') == $p->id)>{{ $p->nomi }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="small text-muted">Sana *</label>
            <input type="date" name="sana" value="{{ old('sana', today()->format('Y-m-d')) }}" class="form-control form-control-sm" required>
        </div>
        <div class="col-6 col-md-5">
            <label class="small text-muted">Qaysi hosil hisobiga</label>
            @include('hosil._ekin_tanlash', ['bosh' => '— faqat pulda —', 'tanlangan' => old('_forma') === 'qarz' ? old('ekin_turi_id') : null])
        </div>
        <div class="col-12">
            @include('hosil._qatorlar', ['rejim' => 'qarz'])
        </div>
        <div class="col-md-9"><input name="izoh" value="{{ old('_forma') === 'qarz' ? old('izoh') : '' }}" class="form-control form-control-sm" placeholder="Nima uchun: avans, o'g'it, yoqilg'i, urug'..."></div>
        <div class="col-md-3 d-grid"><button class="btn btn-sm btn-warning">Qarzni yozish</button></div>
    </div>
    @if (old('_forma') === 'qarz' && $errors->any())
        <div class="text-danger small mt-1">{{ $errors->first() }}</div>
    @endif
</form>
