@extends('layout')
@section('title', 'Hisobotlar')

@php
    $ga = fn ($v) => number_format((float) $v, 2, ',', ' ');
    $t = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', ' '), '0'), ',');
    $som = fn ($v) => number_format((float) $v, 0, '.', ' ');
    $foizRang = fn ($f) => $f === null ? '' : ($f >= 100 ? 'text-success' : ($f >= 80 ? 'text-warning' : 'text-danger'));
    $tablar = ['ekinlar' => 'Ekin turlari', 'toifalar' => 'Fermer toifalari', 'rejalar' => 'Reja bajarilishi', 'qarzdorlik' => 'Soliq qarzdorligi', 'hosil' => 'Hosil topshirish'];
@endphp

@section('content')
<div class="container-fluid py-4 px-lg-4">
    <h4 class="mb-3">Hisobotlar</h4>

    <form class="row g-2 mb-3 align-items-end">
        <input type="hidden" name="bolim" id="bolim" value="{{ $bolim }}">
        @if ($tumanlar->count() > 1)
            <div class="col-md-3"><label class="small text-muted">Tuman</label>
                <select name="tuman_id" class="form-select"><option value="">Barcha tumanlar</option>
                    @foreach ($tumanlar as $tm)<option value="{{ $tm->id }}" @selected($tumanId == $tm->id)>{{ $tm->nomi }}</option>@endforeach
                </select></div>
        @endif
        <div class="col-4 col-md-2"><label class="small text-muted">Yil (ekin, reja)</label>
            <select name="yil" class="form-select">
                @foreach (array_unique(array_merge($rejalar['yillar'], [$rejalar['yil']])) as $y)
                    <option value="{{ $y }}" @selected($rejalar['yil'] == $y)>{{ $y }}</option>
                @endforeach
            </select></div>
        <div class="col-4 col-md-2"><label class="small text-muted">Hosil: sanadan</label><input type="date" name="dan" value="{{ $hosil['dan'] }}" class="form-control"></div>
        <div class="col-4 col-md-2"><label class="small text-muted">sanagacha</label><input type="date" name="gacha" value="{{ $hosil['gacha'] }}" class="form-control"></div>
        <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Ko'rsatish</button></div>
    </form>

    <ul class="nav nav-tabs" role="tablist">
        @foreach ($tablar as $k => $v)
            <li class="nav-item">
                <button class="nav-link @if($bolim === $k) active @endif" data-bs-toggle="tab" data-bs-target="#tab-{{ $k }}" type="button"
                        onclick="document.getElementById('bolim').value='{{ $k }}'">{{ $v }}</button>
            </li>
        @endforeach
    </ul>

    <div class="tab-content card card-body shadow-sm border-top-0 rounded-top-0">
        {{-- ===== Ekin turlari ===== --}}
        <div class="tab-pane fade @if($bolim === 'ekinlar') show active @endif" id="tab-ekinlar">
            <h6>{{ $ekinlar['yil'] }}-yil konturlarga ekilgan ekinlar</h6>
            <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th>Ekin turi</th><th class="text-end">Konturlar</th><th class="text-end">Fermerlar</th><th class="text-end">Xarita bo'yicha, ga</th><th class="text-end">Hujjat bo'yicha, ga</th></tr></thead>
                <tbody>
                @forelse ($ekinlar['qatorlar'] as $r)
                    <tr><td>{{ $r['ekin'] }}</td><td class="text-end">{{ $r['konturlar'] }}</td><td class="text-end">{{ $r['fermerlar'] }}</td>
                        <td class="text-end">{{ $ga($r['xarita_ga']) }}</td><td class="text-end">{{ $ga($r['hujjat_ga']) }}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-muted">Ma'lumot yo'q</td></tr>
                @endforelse
                </tbody>
                <tfoot class="fw-bold"><tr><td>Jami</td><td class="text-end">{{ $ekinlar['jami']['konturlar'] }}</td><td></td>
                    <td class="text-end">{{ $ga($ekinlar['jami']['xarita_ga']) }}</td><td class="text-end">{{ $ga($ekinlar['jami']['hujjat_ga']) }}</td></tr></tfoot>
            </table>
            </div>
        </div>

        {{-- ===== Toifalar ===== --}}
        <div class="tab-pane fade @if($bolim === 'toifalar') show active @endif" id="tab-toifalar">
            <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th>Toifa</th><th class="text-end">Fermerlar</th><th class="text-end">Konturlar</th><th class="text-end">Maydon, ga</th><th class="text-end">Qarzdorlar</th><th class="text-end">Soliq qarzi, so'm</th></tr></thead>
                <tbody>
                @forelse ($toifalar['qatorlar'] as $r)
                    <tr>
                        <td>
                            @if ($r['rang'])<span class="badge" style="background: {{ $r['rang'] }}">&nbsp;</span>@endif
                            {{ $r['toifa'] }} @if($r['toifa_tumani'])<span class="small text-muted">({{ $r['toifa_tumani'] }})</span>@endif
                        </td>
                        <td class="text-end">{{ $r['fermerlar'] }}</td><td class="text-end">{{ $r['konturlar'] }}</td><td class="text-end">{{ $ga($r['ga']) }}</td>
                        <td class="text-end">{{ $r['qarzdorlar'] }}</td><td class="text-end {{ $r['qarz'] > 0 ? 'text-danger' : '' }}">{{ $som($r['qarz']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted">Ma'lumot yo'q</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
        </div>

        {{-- ===== Rejalar ===== --}}
        <div class="tab-pane fade @if($bolim === 'rejalar') show active @endif" id="tab-rejalar">
            <h6>{{ $rejalar['yil'] }}-yil: ko'rsatkichlar bo'yicha</h6>
            <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead><tr><th>Ko'rsatkich</th><th class="text-end">Fermerlar</th><th class="text-end">Reja</th><th class="text-end">Bajarildi</th><th class="text-end">Foiz</th><th class="text-end">Bajarmaganlar</th></tr></thead>
                <tbody>
                @forelse ($rejalar['korsatkichlar'] as $r)
                    <tr><td>{{ $r['korsatkich'] }}</td><td class="text-end">{{ $r['fermerlar'] }}</td>
                        <td class="text-end">{{ $t($r['reja']) }} {{ $r['birlik'] }}</td><td class="text-end">{{ $t($r['bajarildi']) }} {{ $r['birlik'] }}</td>
                        <td class="text-end fw-bold {{ $foizRang($r['foiz']) }}">{{ $r['foiz'] === null ? '—' : $r['foiz'] . '%' }}</td>
                        <td class="text-end">{{ $r['bajarmaganlar'] }}</td></tr>
                @empty
                    <tr><td colspan="6" class="text-muted">Bu yil uchun rejalar kiritilmagan</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
            <h6>Fermerlar kesimida (eng past bajarilishdan)</h6>
            <div class="table-responsive" style="max-height: 500px">
            <table class="table table-sm table-hover mb-0">
                <thead class="sticky-top bg-white"><tr><th>Fermer</th><th>Tuman</th><th>Ko'rsatkich</th><th class="text-end">Reja</th><th class="text-end">Bajarildi</th><th class="text-end">Foiz</th></tr></thead>
                <tbody>
                @foreach ($rejalar['fermerlar'] as $r)
                    <tr><td><a href="{{ route('fermerlar.show', $r['fermer_id']) }}#rejalar">{{ $r['fermer'] }}</a></td><td class="small">{{ $r['tuman'] }}</td>
                        <td>{{ $r['korsatkich'] }}</td><td class="text-end">{{ $t($r['reja']) }} {{ $r['birlik'] }}</td>
                        <td class="text-end">{{ $r['bajarildi'] === null ? '—' : $t($r['bajarildi']) . ' ' . $r['birlik'] }}</td>
                        <td class="text-end fw-bold {{ $foizRang($r['foiz']) }}">{{ $r['foiz'] === null ? '—' : $r['foiz'] . '%' }}</td></tr>
                @endforeach
                </tbody>
            </table>
            </div>
        </div>

        {{-- ===== Qarzdorlik ===== --}}
        <div class="tab-pane fade @if($bolim === 'qarzdorlik') show active @endif" id="tab-qarzdorlik">
            <p><b>{{ $qarzdorlik['soni'] }}</b> ta qarzdor fermer, jami <b class="text-danger">{{ $som($qarzdorlik['jami']) }} so'm</b></p>
            @if (count($qarzdorlik['tumanlar']) > 1)
                <table class="table table-sm w-auto">
                    <thead><tr><th>Tuman</th><th class="text-end">Qarzdorlar</th><th class="text-end">Qarz, so'm</th></tr></thead>
                    @foreach ($qarzdorlik['tumanlar'] as $r)
                        <tr><td>{{ $r['tuman'] }}</td><td class="text-end">{{ $r['soni'] }}</td><td class="text-end">{{ $som($r['qarz']) }}</td></tr>
                    @endforeach
                </table>
            @endif
            <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th>Fermer</th><th>STIR</th><th>Rahbar</th><th>Telefon</th><th>Tuman</th><th class="text-end">Qarz, so'm</th><th>Sana</th></tr></thead>
                <tbody>
                @forelse ($qarzdorlik['fermerlar'] as $r)
                    <tr><td><a href="{{ route('fermerlar.show', $r['fermer_id']) }}">{{ $r['fermer'] }}</a></td><td>{{ $r['stir'] }}</td><td>{{ $r['rahbar'] }}</td>
                        <td>{{ $r['telefon'] }}</td><td class="small">{{ $r['tuman'] }}</td>
                        <td class="text-end text-danger fw-semibold">{{ $som($r['qarz']) }}</td>
                        <td class="small">{{ $r['sana'] ? \Illuminate\Support\Carbon::parse($r['sana'])->format('d.m.Y') : '' }}</td></tr>
                @empty
                    <tr><td colspan="7" class="text-muted">Qarzdor fermerlar yo'q</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
        </div>

        {{-- ===== Hosil ===== --}}
        <div class="tab-pane fade @if($bolim === 'hosil') show active @endif" id="tab-hosil">
            <p class="mb-2">
                {{ \Illuminate\Support\Carbon::parse($hosil['dan'])->format('d.m.Y') }} — {{ \Illuminate\Support\Carbon::parse($hosil['gacha'])->format('d.m.Y') }}:
                jami <b>{{ $t($hosil['jami']['miqdor']) }} t</b>,
                pullik <b class="text-success">{{ $t($hosil['jami']['pullik']) }} t</b>,
                qarz uzish uchun <b class="text-warning">{{ $t($hosil['jami']['qarz_uzish']) }} t</b>,
                summa <b>{{ $som($hosil['jami']['summa']) }} so'm</b>.
                Punktlarga qarz qoldig'i: <b class="{{ $hosil['punkt_qarzi']['qoldiq'] > 0 ? 'text-danger' : '' }}">{{ $som($hosil['punkt_qarzi']['qoldiq']) }} so'm</b>
                (berilgan {{ $som($hosil['punkt_qarzi']['berilgan']) }}, hosil bilan uzilgan {{ $som($hosil['punkt_qarzi']['uzildi']) }}).
            </p>
            <div class="row g-3">
                @foreach (['ekinlar' => 'Ekinlar bo\'yicha', 'punktlar' => 'Punktlar bo\'yicha', 'kunlar' => 'Kunlar bo\'yicha'] as $k => $sarlavha)
                    <div class="col-xl-4">
                        <h6>{{ $sarlavha }}</h6>
                        <table class="table table-sm table-hover">
                            <thead><tr><th>{{ $k === 'kunlar' ? 'Sana' : ($k === 'punktlar' ? 'Punkt' : 'Ekin') }}</th><th class="text-end">Jami, t</th><th class="text-end">Pullik</th><th class="text-end">Qarz uzish</th><th class="text-end">Fermer</th></tr></thead>
                            <tbody>
                            @forelse ($hosil[$k] as $r)
                                <tr>
                                    <td>{{ $k === 'kunlar' ? \Illuminate\Support\Carbon::parse($r['sana'])->format('d.m.Y') : ($r['punkt'] ?? $r['ekin']) }}</td>
                                    <td class="text-end fw-semibold">{{ $t($r['miqdor']) }}</td><td class="text-end">{{ $t($r['pullik']) }}</td>
                                    <td class="text-end">{{ $t($r['qarz_uzish']) }}</td><td class="text-end">{{ $r['fermerlar'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted">Ma'lumot yo'q</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
