@extends('layout')
@section('title', $fermer->nomi)

@php
    $ga = fn ($v) => $v === null ? '—' : number_format((float) $v, 2, '.', ' ');
    $son = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 2, '.', ' '), '0'), '.');
    $faol = $fermer->topshiriqlar->where('bajarildi', false);
    $bajarilgan = $fermer->topshiriqlar->where('bajarildi', true)->sortByDesc('bajarilgan_sana');
    $joriyYil = (int) now()->year;
    $rejaYillar = $fermer->rejalar->groupBy('yil');
@endphp

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-1">
                {{ $fermer->nomi }}
                @if ($fermer->toifa)
                    <span class="badge fs-6 align-middle" style="background: {{ $fermer->toifa->rang }}; color: {{ $fermer->toifa->matnRangi() }}">{{ $fermer->toifa->nomi }}</span>
                @endif
            </h4>
            <div class="text-muted">STIR {{ $fermer->stir }} · {{ $fermer->tuman?->nomi }}</div>
            @if ($fermer->yonalishlar->isNotEmpty())
                <div class="mt-1">
                    @foreach ($fermer->yonalishlar as $y)
                        <span class="badge bg-light text-dark border">{{ $y->nomi }}</span>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('xarita', ['fermer_id' => $fermer->id]) }}" class="btn btn-success">Xaritada ko'rish</a>
            @can('fermer.tahrir')
                <a href="{{ route('fermerlar.edit', $fermer) }}" class="btn btn-outline-primary">Tahrirlash</a>
            @endcan
        </div>
    </div>

    {{-- ===== Eslatmalar: bajarilmagan topshiriqlar ===== --}}
    @if ($faol->isNotEmpty())
        <div class="alert {{ $faol->contains(fn ($t) => $t->holat() === 'muddati_otgan') ? 'alert-danger' : 'alert-warning' }} shadow-sm">
            <div class="fw-bold mb-1">Eslatma: {{ $faol->count() }} ta bajarilmagan topshiriq</div>
            <ul class="mb-0 ps-3">
                @foreach ($faol->take(5) as $t)
                    <li>
                        {{ $t->matn }}
                        <span class="small">
                            @if ($t->muddat) — muddat {{ $t->muddat->format('d.m.Y') }} @endif
                            <span class="badge bg-{{ $t->holatRangi() }}">{{ $t->holatNomi() }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
            @if ($faol->count() > 5)<a href="#topshiriqlar" class="small">Barchasi...</a>@endif
        </div>
    @endif

    <div class="row g-4">
        {{-- ===== Chap ustun: asosiy ma'lumot ===== --}}
        <div class="col-lg-4">
            <div class="card shadow-sm mb-4"><div class="card-body">
                <dl class="mb-0">
                    <dt>Rahbar</dt><dd>{{ $fermer->rahbar ?: '—' }}</dd>
                    <dt>Telefon</dt>
                    <dd>
                        @if ($fermer->telefon)
                            <a href="tel:{{ preg_replace('/[^\d+]/', '', $fermer->telefon) }}">{{ $fermer->telefon }}</a>
                        @else — @endif
                    </dd>
                    <dt>Soliq qarzi</dt>
                    <dd>
                        @if ($fermer->qarzdormi())
                            <span class="text-danger fw-bold">{{ number_format($fermer->soliq_qarzi, 0, '.', ' ') }} so'm</span>
                        @elseif ($fermer->soliq_qarzi !== null)
                            <span class="text-success">Qarz yo'q</span>
                        @else
                            <span class="text-muted">Kiritilmagan</span>
                        @endif
                        @if ($fermer->soliq_qarzi_sana)
                            <div class="small text-muted">{{ $fermer->soliq_qarzi_sana->format('d.m.Y') }} holatiga</div>
                        @endif
                    </dd>
                    <dt>Konturlar soni</dt><dd>{{ $maydonlar->count() }}</dd>
                    <dt>Hujjat bo'yicha jami</dt><dd>{{ $ga($maydonlar->sum('hujjat_maydon_ga')) }} ga</dd>
                    <dt>Xarita bo'yicha jami</dt><dd>{{ $ga($maydonlar->sum('maydon_ga')) }} ga</dd>
                    @if ($fermer->izoh)<dt>Izoh</dt><dd>{{ $fermer->izoh }}</dd>@endif
                </dl>
            </div></div>

            <div class="card shadow-sm"><div class="card-body">
                <h6>Egalik tarixi</h6>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Kontur</th><th>Dan</th><th>Gacha</th></tr></thead>
                    <tbody>
                    @forelse ($tarix as $t)
                        <tr>
                            <td>{{ $t->maydon?->kontur_raqami ?? "o'chirilgan" }}</td>
                            <td>{{ $t->dan->format('d.m.Y') }}</td>
                            <td>{{ $t->gacha?->format('d.m.Y') ?? 'hozirgacha' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">Yo'q</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div></div>
        </div>

        {{-- ===== O'ng ustun ===== --}}
        <div class="col-lg-8">

            {{-- ----- Yillik rejalar ----- --}}
            <div class="card shadow-sm mb-4" id="rejalar"><div class="card-body">
                <h5>Yillik rejalar va bajarilishi</h5>

                @if ($fermer->rejalar->isEmpty())
                    <p class="text-muted">Rejalar kiritilmagan.</p>
                @else
                    <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Yil</th><th>Ko'rsatkich</th><th class="text-end">Reja</th><th class="text-end">Bajarildi</th><th style="width:30%">Bajarilishi</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($rejaYillar as $yil => $rejalar)
                            @foreach ($rejalar as $r)
                                @php($foiz = $r->foiz())
                                <tr class="{{ $yil == $joriyYil ? 'table-info' : '' }}">
                                    <td class="fw-semibold">{{ $yil }}@if($yil == $joriyYil) <span class="badge bg-info text-dark">bu yil</span>@endif</td>
                                    <td>{{ $r->korsatkich }}@if($r->izoh)<div class="small text-muted">{{ $r->izoh }}</div>@endif</td>
                                    <td class="text-end">{{ $son($r->reja) }} {{ $r->birlik }}</td>
                                    <td class="text-end">{{ $r->bajarildi === null ? '—' : $son($r->bajarildi) . ' ' . $r->birlik }}</td>
                                    <td>
                                        @if ($foiz !== null)
                                            <div class="progress" style="height: 18px" title="{{ $foiz }}%">
                                                <div class="progress-bar {{ $foiz >= 100 ? 'bg-success' : ($foiz >= 80 ? 'bg-warning' : 'bg-danger') }}"
                                                     style="width: {{ min(100, $foiz) }}%">{{ $foiz }}%</div>
                                            </div>
                                        @else
                                            <span class="text-muted small">{{ $yil >= $joriyYil ? 'jarayonda' : 'kiritilmagan' }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @can('fermer.tahrir')
                                            <button type="button" class="btn btn-sm btn-outline-primary reja-tahrir"
                                                    data-yil="{{ $r->yil }}" data-korsatkich="{{ $r->korsatkich }}" data-birlik="{{ $r->birlik }}"
                                                    data-reja="{{ $r->reja }}" data-bajarildi="{{ $r->bajarildi }}" data-izoh="{{ $r->izoh }}">✎</button>
                                            <form method="POST" action="{{ route('rejalar.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Rejani o\'chirasizmi?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">×</button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                        </tbody>
                    </table>
                    </div>
                @endif

                @can('fermer.tahrir')
                    <form method="POST" action="{{ route('rejalar.store', $fermer) }}" id="reja-forma" class="border rounded p-2 bg-light">
                        @csrf
                        <div class="small text-muted mb-2">Reja qo'shish. Shu yil va ko'rsatkich bo'yicha reja bor bo'lsa — yangilanadi.</div>
                        <div class="row g-2">
                            <div class="col-4 col-md-2"><input name="yil" type="number" value="{{ old('yil', $joriyYil) }}" class="form-control form-control-sm" placeholder="Yil" required></div>
                            <div class="col-8 col-md-3">
                                <input name="korsatkich" list="korsatkichlar" value="{{ old('korsatkich') }}" class="form-control form-control-sm" placeholder="Ko'rsatkich (Paxta...)" required>
                                <datalist id="korsatkichlar">@foreach (\App\Models\FermerReja::KORSATKICHLAR as $k)<option value="{{ $k }}"></option>@endforeach</datalist>
                            </div>
                            <div class="col-4 col-md-2"><input name="reja" inputmode="decimal" value="{{ old('reja') }}" class="form-control form-control-sm" placeholder="Reja" required></div>
                            <div class="col-4 col-md-2"><input name="bajarildi" inputmode="decimal" value="{{ old('bajarildi') }}" class="form-control form-control-sm" placeholder="Bajarildi"></div>
                            <div class="col-4 col-md-2">
                                <input name="birlik" list="birliklar" value="{{ old('birlik', 'tonna') }}" class="form-control form-control-sm" required>
                                <datalist id="birliklar">@foreach (\App\Models\FermerReja::BIRLIKLAR as $b)<option value="{{ $b }}"></option>@endforeach</datalist>
                            </div>
                            <div class="col-md-1 d-grid"><button class="btn btn-sm btn-success">+</button></div>
                            <div class="col-12"><input name="izoh" value="{{ old('izoh') }}" class="form-control form-control-sm" placeholder="Izoh (ixtiyoriy)"></div>
                        </div>
                        @if ($errors->hasAny(['yil', 'korsatkich', 'reja', 'bajarildi', 'birlik']))
                            <div class="text-danger small mt-1">{{ $errors->first() }}</div>
                        @endif
                    </form>
                @endcan
            </div></div>

            {{-- ----- Og'zaki topshiriqlar ----- --}}
            <div class="card shadow-sm mb-4" id="topshiriqlar"><div class="card-body">
                <h5>Og'zaki topshiriqlar</h5>

                @can('fermer.tahrir')
                    <form method="POST" action="{{ route('topshiriqlar.store', $fermer) }}" class="border rounded p-2 bg-light mb-3">
                        @csrf
                        <textarea name="matn" rows="2" class="form-control form-control-sm mb-2 @error('matn') is-invalid @enderror"
                                  placeholder="Topshiriq matni, masalan: 15-dekabrgacha ariqlarni tozalash" required>{{ old('matn') }}</textarea>
                        <div class="row g-2">
                            <div class="col-md-4"><input name="beruvchi" value="{{ old('beruvchi') }}" class="form-control form-control-sm" placeholder="Kim bergan (masalan, tuman hokimi)"></div>
                            <div class="col-6 col-md-3">
                                <label class="small text-muted">Berilgan sana</label>
                                <input type="date" name="berilgan_sana" value="{{ old('berilgan_sana', today()->format('Y-m-d')) }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="small text-muted">Muddat</label>
                                <input type="date" name="muddat" value="{{ old('muddat') }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2 d-grid align-items-end"><button class="btn btn-sm btn-success">Qo'shish</button></div>
                        </div>
                        @error('matn')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </form>
                @endcan

                @forelse ($faol as $t)
                    @include('topshiriqlar._element', ['t' => $t])
                @empty
                    <p class="text-muted mb-2">Bajarilmagan topshiriq yo'q.</p>
                @endforelse

                @if ($bajarilgan->isNotEmpty())
                    <details class="mt-2">
                        <summary class="text-muted">Bajarilgan topshiriqlar ({{ $bajarilgan->count() }})</summary>
                        <div class="mt-2">
                            @foreach ($bajarilgan as $t)
                                @include('topshiriqlar._element', ['t' => $t])
                            @endforeach
                        </div>
                    </details>
                @endif
            </div></div>

            {{-- ----- Konturlar ----- --}}
            <div class="card shadow-sm"><div class="card-body">
                <h5>Biriktirilgan konturlar</h5>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Kontur</th><th>Massiv</th><th>Ekin</th><th class="text-end">Hujjat, ga</th><th class="text-end">Xarita, ga</th><th>Ijara oxiri</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($maydonlar as $m)
                        <tr>
                            <td>{{ $m->kontur_raqami }}</td>
                            <td>{{ $m->massiv }}</td>
                            <td>{{ $m->ekin_turi }}</td>
                            <td class="text-end">{{ $ga($m->hujjat_maydon_ga) }}</td>
                            <td class="text-end">{{ $ga($m->maydon_ga) }}</td>
                            <td>{{ $m->ijara_oxiri?->format('d.m.Y') }}</td>
                            <td class="text-end">
                                @if ($m->chizilganmi())
                                    <a href="{{ route('xarita', ['maydon' => $m->id]) }}" class="btn btn-sm btn-outline-success">Xaritada</a>
                                @else
                                    <span class="badge bg-secondary">chizilmagan</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted">Kontur biriktirilmagan</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Reja qatoridagi ✎ tugmasi — ma'lumotlarni pastdagi formaga o'tkazadi
document.querySelectorAll('.reja-tahrir').forEach(b => b.addEventListener('click', () => {
    const f = document.getElementById('reja-forma');
    for (const k of ['yil', 'korsatkich', 'birlik', 'reja', 'bajarildi', 'izoh']) f.elements[k].value = b.dataset[k] ?? '';
    f.scrollIntoView({ behavior: 'smooth', block: 'center' });
    f.elements['bajarildi'].focus();
}));
</script>
@endpush
