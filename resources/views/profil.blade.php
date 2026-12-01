@extends('layout')
@section('title', 'Profil')

@section('content')
<div class="container py-4" style="max-width: 600px">
    <h4>Profil</h4>
    <form method="POST" action="{{ route('profil') }}" class="card card-body shadow-sm">
        @csrf @method('PUT')

        <dl class="row small mb-3">
            <dt class="col-4">Login</dt><dd class="col-8">{{ $u->login }}</dd>
            <dt class="col-4">Rol</dt><dd class="col-8">{{ $u->rolNomi() }}</dd>
            <dt class="col-4">Tuman</dt><dd class="col-8">{{ $u->tuman?->nomi ?? 'Barcha tumanlar' }}</dd>
        </dl>

        <div class="mb-3">
            <label class="form-label">F.I.Sh.</label>
            <input name="name" value="{{ old('name', $u->name) }}" class="form-control @error('name') is-invalid @enderror">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label">Telefon</label>
            <input name="telefon" value="{{ old('telefon', $u->telefon) }}" class="form-control">
        </div>

        <h6 class="mt-2">Parolni almashtirish</h6>
        <p class="small text-muted">O'zgartirmasangiz, bo'sh qoldiring.</p>
        <div class="mb-3">
            <label class="form-label">Joriy parol</label>
            <input type="password" name="joriy_parol" class="form-control @error('joriy_parol') is-invalid @enderror">
            @error('joriy_parol')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="row g-2 mb-3">
            <div class="col">
                <label class="form-label">Yangi parol</label>
                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col">
                <label class="form-label">Takrorlang</label>
                <input type="password" name="password_confirmation" class="form-control">
            </div>
        </div>

        <div><button class="btn btn-success">Saqlash</button></div>
    </form>
</div>
@endsection
