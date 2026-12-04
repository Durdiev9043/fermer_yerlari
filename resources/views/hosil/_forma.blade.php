{{-- Hosil topshirish formasi. $fermer berilsa — shu fermer uchun, aks holda fermer tanlanadi --}}
@php($formaId = 'hosil-forma-' . ($fermer->id ?? 'umumiy'))
<form method="POST" id="{{ $formaId }}" class="border rounded p-2 bg-light"
      action="{{ isset($fermer) ? route('hosil.store', $fermer) : '#' }}"
      @unless(isset($fermer)) onsubmit="if (!this.fermer.value) { alert('Fermerni tanlang'); return false; } this.action = this.dataset.url.replace('/fermerlar/0/', '/fermerlar/' + this.fermer.value + '/');" data-url="{{ route('hosil.store', 0) }}" @endunless>
    @csrf
    <div class="row g-2">
        @unless (isset($fermer))
            <div class="col-md-4">
                <label class="small text-muted">Fermer *</label>
                <select name="fermer" class="form-select form-select-sm hosil-fermer" required>
                    <option value="">— tanlang —</option>
                    @foreach ($fermerlar as $f)
                        <option value="{{ $f->id }}" data-tuman="{{ $f->tuman_id }}" @selected(old('fermer', request('fermer_id')) == $f->id)>{{ $f->nomi }} ({{ $f->stir }})</option>
                    @endforeach
                </select>
            </div>
        @endunless
        <div class="col-md-{{ isset($fermer) ? 4 : 3 }}">
            <label class="small text-muted">Qabul punkti *</label>
            <select name="punkt_id" class="form-select form-select-sm hosil-punkt" required>
                <option value="">— tanlang —</option>
                @foreach ($punktlar as $p)
                    <option value="{{ $p->id }}" data-tuman="{{ $p->tuman_id }}" @selected(old('punkt_id') == $p->id || auth()->user()->punktCheklovi() === $p->id)>{{ $p->nomi }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="small text-muted">Sana *</label>
            <input type="date" name="sana" value="{{ old('sana', today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" class="form-control form-control-sm" required>
        </div>
        <div class="col-6 col-md-{{ isset($fermer) ? 3 : 3 }}">
            <label class="small text-muted">Ekin *</label>
            <input name="ekin" list="hosil-ekinlar" value="{{ old('ekin', 'Paxta') }}" class="form-control form-control-sm" required>
            <datalist id="hosil-ekinlar">@foreach (\App\Support\Ekin::ROYXAT as $e)<option value="{{ $e }}"></option>@endforeach</datalist>
        </div>
        <div class="col-4 col-md-2">
            <label class="small text-muted">Miqdor, tonna *</label>
            <input name="miqdor" inputmode="decimal" value="{{ old('miqdor') }}" class="form-control form-control-sm" placeholder="3,25" required>
        </div>
        <div class="col-4 col-md-2">
            <label class="small text-muted">Narx, so'm/t</label>
            <input name="narx" inputmode="decimal" value="{{ old('narx') }}" class="form-control form-control-sm">
        </div>
        <div class="col-4 col-md-2">
            <label class="small text-muted">Summa, so'm</label>
            <input name="summa" inputmode="decimal" value="{{ old('summa') }}" class="form-control form-control-sm" placeholder="avtomatik">
        </div>
        <div class="col-md-3">
            <label class="small text-muted d-block">Turi *</label>
            <div class="btn-group btn-group-sm w-100" role="group">
                <input type="radio" class="btn-check" name="turi" value="pullik" id="{{ $formaId }}-p" @checked(old('turi', 'pullik') === 'pullik')>
                <label class="btn btn-outline-success" for="{{ $formaId }}-p">Pullik</label>
                <input type="radio" class="btn-check" name="turi" value="qarz_uzish" id="{{ $formaId }}-q" @checked(old('turi') === 'qarz_uzish')>
                <label class="btn btn-outline-warning" for="{{ $formaId }}-q">Qarz uzish uchun</label>
            </div>
        </div>
        <div class="col-md-{{ isset($fermer) ? 9 : 5 }}">
            <label class="small text-muted">Izoh</label>
            <input name="izoh" value="{{ old('izoh') }}" class="form-control form-control-sm" placeholder="masalan: kvitansiya raqami">
        </div>
        <div class="col-md-{{ isset($fermer) ? 3 : 2 }} d-grid align-items-end">
            <label class="small d-none d-md-block">&nbsp;</label>
            <button class="btn btn-sm btn-success">Yozish</button>
        </div>
    </div>
    @if ($errors->hasAny(['punkt_id', 'sana', 'ekin', 'miqdor', 'narx', 'summa', 'turi']))
        <div class="text-danger small mt-1">{{ $errors->first() }}</div>
    @endif
</form>
<script>
// Punktlar ro'yxatida faqat fermer tumanidagi punktlar ko'rinadi
(function () {
    const f = document.getElementById(@json($formaId));
    const fermer = f.querySelector('.hosil-fermer'), punkt = f.querySelector('.hosil-punkt');
    const tuman = @json(isset($fermer) ? (string) $fermer->tuman_id : null);
    function filtrla() {
        const t = fermer ? fermer.options[fermer.selectedIndex]?.dataset.tuman : tuman;
        for (const o of punkt.options) {
            if (!o.value) continue;
            const mos = !t || o.dataset.tuman === t;
            o.hidden = !mos;
            if (!mos && o.selected) punkt.value = '';
        }
    }
    if (fermer) fermer.addEventListener('change', filtrla);
    filtrla();
})();
</script>
