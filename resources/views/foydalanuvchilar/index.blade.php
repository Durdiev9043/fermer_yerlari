@extends('layout')
@section('title', 'Foydalanuvchilar')

@section('content')
<div class="container-fluid py-4 px-lg-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Foydalanuvchilar</h4>
        <a href="{{ route('foydalanuvchilar.create') }}" class="btn btn-success">+ Yangi foydalanuvchi</a>
    </div>

    <form class="row g-2 mb-3">
        <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="F.I.Sh. yoki login"></div>
        @if ($viloyatlar->count() > 1)
            <div class="col-md-2">
                <select name="viloyat_id" class="form-select">
                    <option value="">Barcha viloyatlar</option>
                    @foreach ($viloyatlar as $v)
                        <option value="{{ $v->id }}" @selected(request('viloyat_id') == $v->id)>{{ $v->nomi }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        @if ($tumanlar->count() > 1)
            <div class="col-md-3">
                <select name="tuman_id" class="form-select">
                    <option value="">Barcha tumanlar</option>
                    @foreach ($tumanlar as $t)
                        <option value="{{ $t->id }}" @selected(request('tuman_id') == $t->id)>{{ $t->nomi }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-md-3">
            <select name="rol" class="form-select">
                <option value="">Barcha rollar</option>
                @foreach ($rollar as $k => $v)
                    <option value="{{ $k }}" @selected(request('rol') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Qidirish</button></div>
    </form>

    <div class="card shadow-sm"><div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>F.I.Sh.</th><th>Login</th><th>Rol</th><th>Hudud</th><th>Telefon</th><th>Oxirgi kirish</th><th>Holat</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($foydalanuvchilar as $f)
                <tr class="@unless($f->faol) text-muted @endunless">
                    <td>{{ $f->name }}</td>
                    <td><code>{{ $f->login }}</code></td>
                    <td>{{ $f->rolNomi() }}</td>
                    <td>{{ $f->hududNomi() }}@if($f->daraja() === 'tuman' && $f->viloyat)<div class="small text-muted">{{ $f->viloyat->nomi }}</div>@endif</td>
                    <td>{{ $f->telefon }}</td>
                    <td class="small">{{ $f->oxirgi_kirish?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td>
                        @if ($f->faol)<span class="badge bg-success">Faol</span>
                        @else<span class="badge bg-danger">Bloklangan</span>@endif
                    </td>
                    <td class="text-end">
                        @if (auth()->user()->superAdminmi() || in_array($f->rol, auth()->user()->yaratadiganRollar(), true))
                            <a href="{{ route('foydalanuvchilar.edit', $f) }}" class="btn btn-sm btn-outline-primary">Tahrirlash</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Topilmadi</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>

    <div class="mt-3">{{ $foydalanuvchilar->links() }}</div>
</div>
@endsection
