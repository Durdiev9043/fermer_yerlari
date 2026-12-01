@extends('layout')
@section('title', 'Jurnal')

@section('content')
<div class="container-fluid py-4 px-lg-4">
    <h4 class="mb-3">Amallar jurnali</h4>

    <form class="row g-2 mb-3">
        <div class="col-md-2"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Kontur / nom"></div>
        @if ($tumanlar->count() > 1)
            <div class="col-md-2">
                <select name="tuman_id" class="form-select">
                    <option value="">Barcha tumanlar</option>
                    @foreach ($tumanlar as $t)
                        <option value="{{ $t->id }}" @selected(request('tuman_id') == $t->id)>{{ $t->nomi }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-md-2">
            <select name="user_id" class="form-select">
                <option value="">Barcha foydalanuvchilar</option>
                @foreach ($foydalanuvchilar as $f)
                    <option value="{{ $f->id }}" @selected(request('user_id') == $f->id)>{{ $f->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="obyekt" class="form-select">
                <option value="">Barcha obyektlar</option>
                @foreach (\App\Models\Amal::OBYEKTLAR as $k => $v)
                    <option value="{{ $k }}" @selected(request('obyekt') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1"><input type="date" name="dan" value="{{ request('dan') }}" class="form-control" title="Sanadan"></div>
        <div class="col-md-1"><input type="date" name="gacha" value="{{ request('gacha') }}" class="form-control" title="Sanagacha"></div>
        <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filtr</button></div>
    </form>

    <div class="card shadow-sm"><div class="card-body">
        @include('jurnal._royxat', ['amallar' => $amallar, 'qisqa' => false])
    </div></div>

    <div class="mt-3">{{ $amallar->links() }}</div>
</div>
@endsection
