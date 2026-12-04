@extends('layout')
@section('title', $f->exists ? 'Foydalanuvchini tahrirlash' : 'Yangi foydalanuvchi')

@php
    $ozi = $f->exists && $f->is(auth()->user());
    $joriyRol = old('rol', $f->rol ?? array_key_last($rollar));
@endphp

@section('content')
<div class="container py-4" style="max-width: 760px">
    <h4>{{ $f->exists ? 'Foydalanuvchini tahrirlash' : 'Yangi foydalanuvchi' }}</h4>

    <form method="POST" action="{{ $f->exists ? route('foydalanuvchilar.update', $f) : route('foydalanuvchilar.store') }}"
          class="card card-body shadow-sm" autocomplete="off">
        @csrf
        @if ($f->exists) @method('PUT') @endif

        <div class="mb-3">
            <label class="form-label">F.I.Sh. *</label>
            <input name="name" value="{{ old('name', $f->name) }}" class="form-control @error('name') is-invalid @enderror">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label">Login *</label>
                <input name="login" value="{{ old('login', $f->login) }}" class="form-control @error('login') is-invalid @enderror">
                @error('login')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Telefon</label>
                <input name="telefon" value="{{ old('telefon', $f->telefon) }}" class="form-control">
            </div>
        </div>

        {{-- Rol va hudud --}}
        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label">Rol *</label>
                <select name="rol" id="rol" class="form-select @error('rol') is-invalid @enderror" @disabled($ozi)>
                    @foreach ($rollar as $k => $v)
                        <option value="{{ $k }}" data-daraja="{{ $darajalar[$k] ?? 'tuman' }}" data-punkt="{{ in_array($k, $punktRollari, true) ? 1 : 0 }}" @selected($joriyRol === $k)>{{ $v }}</option>
                    @endforeach
                </select>
                @error('rol')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @if ($ozi)
                    <input type="hidden" name="rol" value="{{ $f->rol }}">
                    <div class="form-text">O'z rolingiz va hududingizni o'zgartira olmaysiz.</div>
                @endif
            </div>

            <div class="col-md-6" id="viloyat-blok">
                <label class="form-label">Viloyat *</label>
                <select name="viloyat_id" class="form-select @error('viloyat_id') is-invalid @enderror" @disabled($ozi)>
                    @if ($viloyatlar->count() > 1)<option value="">— tanlang —</option>@endif
                    @foreach ($viloyatlar as $v)
                        <option value="{{ $v->id }}" @selected(old('viloyat_id', $f->viloyat_id) == $v->id)>{{ $v->nomi }}</option>
                    @endforeach
                </select>
                @error('viloyat_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6" id="tuman-blok">
                <label class="form-label">Tuman *</label>
                <select name="tuman_id" class="form-select @error('tuman_id') is-invalid @enderror" @disabled($ozi)>
                    @if ($tumanlar->count() > 1)<option value="">— tanlang —</option>@endif
                    @foreach ($tumanlar as $t)
                        <option value="{{ $t->id }}" @selected(old('tuman_id', $f->tuman_id) == $t->id)>{{ $t->nomi }}</option>
                    @endforeach
                </select>
                @error('tuman_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6" id="punkt-blok">
                <label class="form-label">Qabul punkti *</label>
                <select name="punkt_id" id="punkt_id" class="form-select @error('punkt_id') is-invalid @enderror" @disabled($ozi)>
                    <option value="">— tanlang —</option>
                    @foreach ($punktlar as $p)
                        <option value="{{ $p->id }}" data-tuman="{{ $p->tuman_id }}" @selected(old('punkt_id', $f->punkt_id) == $p->id)>{{ $p->nomi }}</option>
                    @endforeach
                </select>
                <div class="form-text">Punkt xodimi hosilni faqat shu punkt nomidan kiritadi.</div>
                @error('punkt_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">E-pochta</label>
            <input name="email" type="email" value="{{ old('email', $f->email) }}" class="form-control @error('email') is-invalid @enderror">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="row g-2 mb-1">
            <div class="col-md-6">
                <label class="form-label">Parol {{ $f->exists ? '' : '*' }}</label>
                <input type="password" name="password" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Parolni takrorlang</label>
                <input type="password" name="password_confirmation" autocomplete="new-password" class="form-control">
            </div>
        </div>
        <div class="form-text mb-3">Kamida 8 belgi.@if($f->exists) O'zgartirmasangiz, bo'sh qoldiring.@endif</div>

        <div class="form-check form-switch mb-3">
            <input type="hidden" name="faol" value="0">
            <input class="form-check-input" type="checkbox" name="faol" value="1" id="faol" @checked(old('faol', $f->faol)) @disabled($ozi)>
            <label class="form-check-label" for="faol">Faol (o'chirilsa — tizimga kira olmaydi)</label>
        </div>

        <div class="d-flex gap-2">
            <button class="btn btn-success">Saqlash</button>
            <a href="{{ route('foydalanuvchilar.index') }}" class="btn btn-secondary">Bekor qilish</a>
        </div>
    </form>

    <div class="card card-body mt-4 small">
        <b>Rollar:</b>
        <table class="table table-sm small mb-1 mt-1">
            <tr><td><b>Super admin</b></td><td>Barcha viloyat va tumanlar; hududlar, toifalar, barcha foydalanuvchilar.</td></tr>
            <tr><td><b>Viloyat rahbari</b></td><td>O'z viloyatidagi barcha tumanlar: ko'rish, kiritish, o'chirish, import, jurnal; viloyat operatori/xodimi va tuman foydalanuvchilarini qo'shadi.</td></tr>
            <tr><td><b>Viloyat operatori</b></td><td>O'z viloyatidagi barcha tumanlar: fermer va konturlarni kiritish, import.</td></tr>
            <tr><td><b>Viloyat xodimi</b></td><td>O'z viloyatidagi barcha tumanlar: faqat ko'rish.</td></tr>
            <tr><td><b>Tuman rahbari</b></td><td>O'z tumani: ko'rish, kiritish, o'chirish, import, jurnal; tuman operatori va xodimini qo'shadi.</td></tr>
            <tr><td><b>Tuman operatori</b></td><td>O'z tumani: fermer va konturlarni kiritish, import.</td></tr>
            <tr><td><b>Tuman xodimi</b></td><td>O'z tumani: faqat ko'rish.</td></tr>
        </table>
        <div class="text-muted">Ruxsatlarni <code>config/ruxsatlar.php</code> faylida o'zgartirish mumkin.</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Rol darajasiga qarab viloyat yoki tuman maydonini ko'rsatish
(function () {
    const rol = document.getElementById('rol');
    const viloyat = document.getElementById('viloyat-blok');
    const tuman = document.getElementById('tuman-blok');
    const punkt = document.getElementById('punkt-blok');
    const tumanSel = document.querySelector('select[name=tuman_id]');
    const punktSel = document.getElementById('punkt_id');
    function yangila() {
        const o = rol.options[rol.selectedIndex];
        const d = o?.dataset.daraja || 'tuman';
        viloyat.classList.toggle('d-none', d !== 'viloyat');
        tuman.classList.toggle('d-none', d !== 'tuman');
        punkt.classList.toggle('d-none', o?.dataset.punkt !== '1');
        // Faqat tanlangan tuman punktlari
        for (const p of punktSel.options) {
            if (p.value) p.hidden = tumanSel.value !== '' && p.dataset.tuman !== tumanSel.value;
        }
        if (punktSel.selectedOptions[0]?.hidden) punktSel.value = '';
    }
    rol.addEventListener('change', yangila);
    tumanSel.addEventListener('change', yangila);
    yangila();
})();
</script>
@endpush
