@extends('layout')
@section('title', $f->exists ? 'Foydalanuvchini tahrirlash' : 'Yangi foydalanuvchi')

@php($ozi = $f->exists && $f->is(auth()->user()))

@section('content')
<div class="container py-4" style="max-width: 720px">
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

        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label">Rol *</label>
                <select name="rol" id="rol" class="form-select @error('rol') is-invalid @enderror" @disabled($ozi)>
                    @foreach ($rollar as $k => $v)
                        <option value="{{ $k }}" @selected(old('rol', $f->rol ?? 'xodim') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
                @error('rol')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @if ($ozi)
                    <input type="hidden" name="rol" value="{{ $f->rol }}">
                    <div class="form-text">O'z rolingizni o'zgartira olmaysiz.</div>
                @endif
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
        <ul class="mb-0">
            <li><b>Super admin</b> — barcha tumanlar, foydalanuvchilar, tumanlar ro'yxati, jurnal.</li>
            <li><b>Tuman rahbari</b> — o'z tumani: ko'rish, tahrirlash, o'chirish, import, operator va xodimlarni boshqarish, jurnal.</li>
            <li><b>Operator</b> — o'z tumani: fermer va konturlarni kiritish, xaritada chizish, import.</li>
            <li><b>Xodim</b> — o'z tumani: faqat ko'rish (xarita, ro'yxatlar, Excel'ga yuklab olish).</li>
        </ul>
        <div class="text-muted mt-1">Ruxsatlarni <code>config/ruxsatlar.php</code> faylida o'zgartirish mumkin.</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const rol = document.getElementById('rol'), blok = document.getElementById('tuman-blok');
    const yangila = () => blok.classList.toggle('d-none', rol.value === 'super_admin');
    rol.addEventListener('change', yangila);
    yangila();
})();
</script>
@endpush
