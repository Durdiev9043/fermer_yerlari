@extends('layout')
@section('title', 'Hisobotlar')

@php
    $ga = fn ($v) => number_format((float) $v, 2, ',', ' ');
    $t = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', ' '), '0'), ',');
    $som = fn ($v) => number_format((float) $v, 0, '.', ' ');
    $foiz = fn ($f) => $f === null ? '—' : rtrim(rtrim(number_format((float) $f, 1, ',', ''), '0'), ',') . '%';
    $foizRang = fn ($f) => $f === null ? '' : ($f >= 100 ? 'text-success' : ($f >= 80 ? 'text-warning' : 'text-danger'));
    $tablar = ['ekinlar' => 'Ekin turlari', 'toifalar' => 'Fermer toifalari', 'rejalar' => 'Reja bajarilishi', 'qarzdorlik' => 'Soliq qarzdorligi', 'hosil' => 'Hosil topshirish'];
    // Birlik bo'yicha yig'indi (reja jadvallari uchun — turli birliklar qo'shilmaydi)
    $birlikJami = fn (array $qatorlar) => collect($qatorlar)->groupBy('birlik')->map(fn ($g, $b) => [
        'birlik'        => $b,
        'reja'          => $g->sum('reja'),
        'bajarildi'     => $g->sum(fn ($r) => $r['bajarildi'] ?? 0),
        'fermerlar'     => $g->sum(fn ($r) => $r['fermerlar'] ?? 0),
        'bajarmaganlar' => $g->sum(fn ($r) => $r['bajarmaganlar'] ?? 0),
        'soni'          => $g->count(),
    ])->values();
    $ek = $ekinlar;
@endphp

@section('content')
<div class="container-fluid py-4 px-lg-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Hisobotlar</h4>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-success" onclick="excelga()">Excelga (CSV)</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">Chop etish</button>
        </div>
    </div>

    <form class="row g-2 mb-3 align-items-end d-print-none">
        <input type="hidden" name="bolim" id="bolim" value="{{ $bolim }}">
        @if ($rejalar['ekin'])<input type="hidden" name="reja_ekin" value="{{ $rejalar['ekin'] }}">@endif
        @if ($rejalar['holat'])<input type="hidden" name="reja_holat" value="{{ $rejalar['holat'] }}">@endif
        @if ($tumanlar->count() > 1)
            <div class="col-md-3"><label class="small text-muted">Tuman</label>
                <select name="tuman_id" class="form-select"><option value="">Barcha tumanlar</option>
                    @foreach ($tumanlar as $tm)<option value="{{ $tm->id }}" @selected($tumanId == $tm->id)>{{ $tm->nomi }}</option>@endforeach
                </select></div>
        @endif
        <div class="col-4 col-md-2"><label class="small text-muted">Yil (ekin, reja)</label>
            <select name="yil" class="form-select">
                @foreach (collect($rejalar['yillar'])->push($rejalar['yil'])->push((int) now()->year)->unique()->sortDesc() as $y)
                    <option value="{{ $y }}" @selected($rejalar['yil'] == $y)>{{ $y }}</option>
                @endforeach
            </select></div>
        <div class="col-4 col-md-2"><label class="small text-muted">Hosil: sanadan</label><input type="date" name="dan" value="{{ $hosil['dan'] }}" class="form-control"></div>
        <div class="col-4 col-md-2"><label class="small text-muted">sanagacha</label><input type="date" name="gacha" value="{{ $hosil['gacha'] }}" class="form-control"></div>
        <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Ko'rsatish</button></div>
    </form>

    <ul class="nav nav-tabs d-print-none" role="tablist">
        @foreach ($tablar as $k => $v)
            <li class="nav-item">
                <button class="nav-link @if($bolim === $k) active @endif" data-bs-toggle="tab" data-bs-target="#tab-{{ $k }}" type="button"
                        data-bolim="{{ $k }}" onclick="document.getElementById('bolim').value='{{ $k }}'">{{ $v }}</button>
            </li>
        @endforeach
    </ul>

    <div class="tab-content card card-body shadow-sm border-top-0 rounded-top-0">
        {{-- ===================== Ekin turlari ===================== --}}
        <div class="tab-pane fade @if($bolim === 'ekinlar') show active @endif" id="tab-ekinlar" data-nomi="Ekin turlari {{ $ek['yil'] }}">
            <h6>{{ $ek['yil'] }}-yil ekin turlari bo'yicha: ekilgan maydon, reja va topshirilgan hosil</h6>
            <div class="table-responsive">
            <table class="table table-sm table-hover table-bordered align-middle mb-1">
                <thead class="table-light text-center small">
                    <tr>
                        <th rowspan="2" class="text-start">Ekin turi</th>
                        <th colspan="4">Ekilgan</th>
                        <th colspan="2">Reja</th>
                        <th colspan="4">Topshirilgan hosil, tonna</th>
                        <th rowspan="2">Summa, so'm</th>
                        <th rowspan="2">Reja bajarilishi</th>
                        <th rowspan="2">Hosildorlik, s/ga</th>
                    </tr>
                    <tr>
                        <th>Kontur</th><th>Fermer</th><th>Hujjat, ga</th><th>Xarita, ga</th>
                        <th>Maydon, ga</th><th>Hosil, t</th>
                        <th>Jami</th><th>Pullik</th><th>Qarz uzish</th><th>Fermer</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($ek['qatorlar'] as $r)
                    <tr>
                        <td class="text-nowrap">@if($r['rang'])<span class="badge me-1" style="background: {{ $r['rang'] }}">&nbsp;</span>@endif{{ $r['ekin'] }}</td>
                        <td class="text-end">{{ $r['konturlar'] ?: '' }}</td>
                        <td class="text-end">{{ $r['fermerlar'] ?: '' }}</td>
                        <td class="text-end">{{ $r['hujjat_ga'] ? $ga($r['hujjat_ga']) : '' }}</td>
                        <td class="text-end">{{ $r['xarita_ga'] ? $ga($r['xarita_ga']) : '' }}</td>
                        <td class="text-end">{{ $r['reja_ga'] ? $ga($r['reja_ga']) : '' }}
                            @if($r['ekilgan_foiz'] !== null)<div class="small {{ $foizRang($r['ekilgan_foiz']) }}">{{ $foiz($r['ekilgan_foiz']) }}</div>@endif</td>
                        <td class="text-end">{{ $r['reja_t'] ? $t($r['reja_t']) : '' }}</td>
                        <td class="text-end fw-semibold">{{ $r['topshirildi_t'] ? $t($r['topshirildi_t']) : '' }}</td>
                        <td class="text-end">{{ $r['pullik_t'] ? $t($r['pullik_t']) : '' }}</td>
                        <td class="text-end">{{ $r['qarz_uzish_t'] ? $t($r['qarz_uzish_t']) : '' }}</td>
                        <td class="text-end">{{ $r['topshirganlar'] ?: '' }}</td>
                        <td class="text-end">{{ $r['summa'] ? $som($r['summa']) : '' }}</td>
                        <td class="text-end fw-bold {{ $foizRang($r['foiz']) }}">{{ $foiz($r['foiz']) }}</td>
                        <td class="text-end">{{ $r['hosildorlik'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="14" class="text-muted">Bu yil uchun ma'lumot yo'q</td></tr>
                @endforelse
                @if ($ek['belgisiz']['konturlar'] > 0)
                    <tr class="text-muted fst-italic">
                        <td>Ekin belgilanmagan</td>
                        <td class="text-end">{{ $ek['belgisiz']['konturlar'] }}</td>
                        <td class="text-end">{{ $ek['belgisiz']['fermerlar'] }}</td>
                        <td class="text-end">{{ $ga($ek['belgisiz']['hujjat_ga']) }}</td>
                        <td class="text-end">{{ $ga($ek['belgisiz']['xarita_ga']) }}</td>
                        <td colspan="9"></td>
                    </tr>
                @endif
                </tbody>
                <tfoot class="fw-bold table-light">
                    <tr>
                        <td>Jami</td>
                        <td class="text-end">{{ $ek['jami']['konturlar'] }}</td>
                        <td></td>
                        <td class="text-end">{{ $ga($ek['jami']['hujjat_ga']) }}</td>
                        <td class="text-end">{{ $ga($ek['jami']['xarita_ga']) }}</td>
                        <td class="text-end">{{ $ga($ek['jami']['reja_ga']) }}</td>
                        <td class="text-end">{{ $t($ek['jami']['reja_t']) }}</td>
                        <td class="text-end">{{ $t($ek['jami']['topshirildi_t']) }}</td>
                        <td class="text-end">{{ $t($ek['jami']['pullik_t']) }}</td>
                        <td class="text-end">{{ $t($ek['jami']['qarz_uzish_t']) }}</td>
                        <td></td>
                        <td class="text-end">{{ $som($ek['jami']['summa']) }}</td>
                        <td class="text-end {{ $foizRang($ek['jami']['foiz']) }}">{{ $foiz($ek['jami']['foiz']) }}</td>
                        <td class="text-end">{{ $ek['jami']['hosildorlik'] ?? '—' }}</td>
                    </tr>
                    @if ($ek['belgisiz']['konturlar'] > 0)
                        <tr class="small fw-normal">
                            <td>Barcha konturlar (belgilanmaganlar bilan)</td>
                            <td class="text-end">{{ $ek['jami']['konturlar'] + $ek['belgisiz']['konturlar'] }}</td><td></td>
                            <td class="text-end">{{ $ga($ek['jami']['hujjat_ga'] + $ek['belgisiz']['hujjat_ga']) }}</td>
                            <td class="text-end">{{ $ga($ek['jami']['xarita_ga'] + $ek['belgisiz']['xarita_ga']) }}</td>
                            <td colspan="9"></td>
                        </tr>
                    @endif
                </tfoot>
            </table>
            </div>
            <div class="small text-muted">
                Ekilgan maydon — konturlarga shu yil yozilgan ekinlardan. Reja — fermerlarning yillik rejasidan (sentner va kg tonnaga o'girilgan).
                Topshirilgan hosil — punktlarga shu yil topshirilgan. Hosildorlik = topshirilgan hosil × 10 / ekilgan maydon.
                Fermerlar soni "Jami"da qo'shilmaydi (bir fermer bir nechta ekin ekishi mumkin).
            </div>
        </div>

        {{-- ===================== Toifalar ===================== --}}
        <div class="tab-pane fade @if($bolim === 'toifalar') show active @endif" id="tab-toifalar" data-nomi="Fermer toifalari">
            <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light"><tr><th>Toifa</th><th class="text-end">Fermerlar</th><th class="text-end">Konturlar</th><th class="text-end">Maydon, ga</th><th class="text-end">Qarzdorlar</th><th class="text-end">Soliq qarzi, so'm</th></tr></thead>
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
                @php($tq = collect($toifalar['qatorlar']))
                <tfoot class="fw-bold table-light"><tr><td>Jami</td>
                    <td class="text-end">{{ $tq->sum('fermerlar') }}</td><td class="text-end">{{ $tq->sum('konturlar') }}</td>
                    <td class="text-end">{{ $ga($tq->sum('ga')) }}</td><td class="text-end">{{ $tq->sum('qarzdorlar') }}</td>
                    <td class="text-end">{{ $som($tq->sum('qarz')) }}</td></tr></tfoot>
            </table>
            </div>
        </div>

        {{-- ===================== Rejalar ===================== --}}
        <div class="tab-pane fade @if($bolim === 'rejalar') show active @endif" id="tab-rejalar"
             data-nomi="Reja bajarilishi {{ $rejalar['yil'] }}{{ $rejalar['ekin'] ? ' ' . $rejalar['ekin'] : '' }}">
            @php($rUrl = fn (array $p) => request()->fullUrlWithQuery($p + ['bolim' => 'rejalar']))
            {{-- Ekin va holat filtri --}}
            <div class="d-flex flex-wrap gap-1 mb-2 d-print-none">
                <a href="{{ $rUrl(['reja_ekin' => null]) }}" class="btn btn-sm {{ $rejalar['ekin'] ? 'btn-outline-secondary' : 'btn-success' }}">Barcha ekinlar</a>
                @foreach ($rejalar['ekinlar'] as $e)
                    <a href="{{ $rUrl(['reja_ekin' => $e]) }}" class="btn btn-sm {{ $rejalar['ekin'] === $e ? 'btn-success' : 'btn-outline-secondary' }}">{{ $e }}</a>
                @endforeach
            </div>
            <div class="d-flex flex-wrap gap-1 mb-3 d-print-none">
                @foreach ([null => 'Barcha fermerlar', 'bajarmagan' => 'Bajarmaganlar', 'bajargan' => 'Bajarganlar', 'kiritilmagan' => 'Bajarilishi kiritilmagan'] as $k => $v)
                    <a href="{{ $rUrl(['reja_holat' => $k ?: null]) }}" class="btn btn-sm {{ ($rejalar['holat'] ?? null) == $k ? 'btn-primary' : 'btn-outline-primary' }}">{{ $v }}</a>
                @endforeach
            </div>

            <h6>{{ $rejalar['yil'] }}-yil: {{ $rejalar['ekin'] ?? 'barcha ekinlar' }} bo'yicha umumiy</h6>
            <div class="table-responsive">
            <table class="table table-sm table-hover table-bordered">
                <thead class="table-light"><tr><th>Ekin</th><th class="text-end">Fermerlar</th><th class="text-end">Reja</th><th class="text-end">Bajarildi</th><th class="text-end">Foiz</th>
                    <th class="text-end">Bajargan</th><th class="text-end">Bajarmagan</th><th class="text-end">Kiritilmagan</th></tr></thead>
                <tbody>
                @forelse ($rejalar['korsatkichlar'] as $r)
                    <tr><td><a href="{{ $rUrl(['reja_ekin' => $r['korsatkich']]) }}">{{ $r['korsatkich'] }}</a></td><td class="text-end">{{ $r['fermerlar'] }}</td>
                        <td class="text-end">{{ $t($r['reja']) }} {{ $r['birlik'] }}</td><td class="text-end">{{ $t($r['bajarildi']) }} {{ $r['birlik'] }}</td>
                        <td class="text-end fw-bold {{ $foizRang($r['foiz']) }}">{{ $foiz($r['foiz']) }}</td>
                        <td class="text-end text-success">{{ $r['bajarganlar'] }}</td><td class="text-end text-danger">{{ $r['bajarmaganlar'] }}</td>
                        <td class="text-end text-muted">{{ $r['kiritilmagan'] }}</td></tr>
                @empty
                    <tr><td colspan="8" class="text-muted">Rejalar kiritilmagan</td></tr>
                @endforelse
                </tbody>
                @if (count($rejalar['korsatkichlar']) > 1)
                    <tfoot class="fw-bold table-light">
                        @foreach ($birlikJami($rejalar['korsatkichlar']) as $j)
                            @php($jf = $j['reja'] > 0 ? round($j['bajarildi'] * 100 / $j['reja'], 1) : null)
                            <tr><td>Jami ({{ $j['birlik'] }})</td><td></td>
                                <td class="text-end">{{ $t($j['reja']) }} {{ $j['birlik'] }}</td><td class="text-end">{{ $t($j['bajarildi']) }} {{ $j['birlik'] }}</td>
                                <td class="text-end {{ $foizRang($jf) }}">{{ $foiz($jf) }}</td>
                                <td class="text-end">{{ collect($rejalar['korsatkichlar'])->where('birlik', $j['birlik'])->sum('bajarganlar') }}</td>
                                <td class="text-end">{{ $j['bajarmaganlar'] }}</td>
                                <td class="text-end">{{ collect($rejalar['korsatkichlar'])->where('birlik', $j['birlik'])->sum('kiritilmagan') }}</td></tr>
                        @endforeach
                    </tfoot>
                @endif
            </table>
            </div>

            {{-- Har bir ekin uchun alohida jadval --}}
            @foreach ($rejalar['guruhlar'] as $g)
                <div class="border rounded p-2 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-1">
                        <h6 class="mb-0">{{ $g['korsatkich'] }} <span class="text-muted fw-normal">({{ $g['birlik'] }}) — {{ $g['fermerlar'] }} ta fermer</span></h6>
                        <div class="small">
                            <span class="text-success">bajargan {{ $g['bajarganlar'] }}</span> ·
                            <span class="text-danger">bajarmagan {{ $g['bajarmaganlar'] }}</span> ·
                            <span class="text-muted">kiritilmagan {{ $g['kiritilmagan'] }}</span>
                        </div>
                    </div>
                    @if ($g['foiz'] !== null)
                        <div class="progress mb-2" style="height: 8px" title="{{ $foiz($g['foiz']) }}">
                            <div class="progress-bar {{ $g['foiz'] >= 100 ? 'bg-success' : ($g['foiz'] >= 80 ? 'bg-warning' : 'bg-danger') }}" style="width: {{ min(100, $g['foiz']) }}%"></div>
                        </div>
                    @endif
                    <div class="table-responsive" style="max-height: 420px">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="sticky-top bg-white"><tr><th>Fermer</th><th>Tuman</th><th class="text-end">Reja, {{ $g['birlik'] }}</th><th class="text-end">Bajarildi</th><th class="text-end">Foiz</th><th class="text-end">Qoldi</th></tr></thead>
                        <tbody>
                        @foreach ($g['qatorlar'] as $r)
                            <tr><td><a href="{{ route('fermerlar.show', $r['fermer_id']) }}#rejalar">{{ $r['fermer'] }}</a>
                                    @if($r['avtomatik'])<span class="badge bg-light text-secondary border" title="Hosil / ekin maydonidan avtomatik">avto</span>@endif</td>
                                <td class="small">{{ $r['tuman'] }}</td>
                                <td class="text-end">{{ $t($r['reja']) }}</td>
                                <td class="text-end">{{ $r['bajarildi'] === null ? '—' : $t($r['bajarildi']) }}</td>
                                <td class="text-end fw-bold {{ $foizRang($r['foiz']) }}">{{ $foiz($r['foiz']) }}</td>
                                <td class="text-end small">{{ $r['bajarildi'] !== null && $r['bajarildi'] < $r['reja'] ? $t($r['reja'] - $r['bajarildi']) : '' }}</td></tr>
                        @endforeach
                        </tbody>
                        <tfoot class="fw-bold table-light sticky-bottom">
                            <tr><td colspan="2">Jami ({{ count($g['qatorlar']) }} ta reja)</td>
                                <td class="text-end">{{ $t($g['reja']) }}</td><td class="text-end">{{ $t($g['bajarildi']) }}</td>
                                <td class="text-end {{ $foizRang($g['foiz']) }}">{{ $foiz($g['foiz']) }}</td>
                                <td class="text-end">{{ $t(collect($g['qatorlar'])->sum(fn ($r) => $r['bajarildi'] !== null && $r['bajarildi'] < $r['reja'] ? $r['reja'] - $r['bajarildi'] : 0)) }}</td></tr>
                        </tfoot>
                    </table>
                    </div>
                </div>
            @endforeach
            @if (empty($rejalar['guruhlar']) && count($rejalar['korsatkichlar']))
                <p class="text-muted">Tanlangan holat bo'yicha fermer topilmadi.</p>
            @endif
        </div>

        {{-- ===================== Qarzdorlik ===================== --}}
        <div class="tab-pane fade @if($bolim === 'qarzdorlik') show active @endif" id="tab-qarzdorlik" data-nomi="Soliq qarzdorligi">
            <p><b>{{ $qarzdorlik['soni'] }}</b> ta qarzdor fermer, jami <b class="text-danger">{{ $som($qarzdorlik['jami']) }} so'm</b></p>
            @if (count($qarzdorlik['tumanlar']) > 1)
                <table class="table table-sm w-auto">
                    <thead class="table-light"><tr><th>Tuman</th><th class="text-end">Qarzdorlar</th><th class="text-end">Qarz, so'm</th></tr></thead>
                    @foreach ($qarzdorlik['tumanlar'] as $r)
                        <tr><td>{{ $r['tuman'] }}</td><td class="text-end">{{ $r['soni'] }}</td><td class="text-end">{{ $som($r['qarz']) }}</td></tr>
                    @endforeach
                    <tfoot class="fw-bold table-light"><tr><td>Jami</td>
                        <td class="text-end">{{ array_sum(array_column($qarzdorlik['tumanlar'], 'soni')) }}</td>
                        <td class="text-end">{{ $som(array_sum(array_column($qarzdorlik['tumanlar'], 'qarz'))) }}</td></tr></tfoot>
                </table>
            @endif
            <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light"><tr><th>Fermer</th><th>STIR</th><th>Rahbar</th><th>Telefon</th><th>Tuman</th><th class="text-end">Qarz, so'm</th><th>Sana</th></tr></thead>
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
                @if ($qarzdorlik['soni'])
                    <tfoot class="fw-bold table-light"><tr><td colspan="5">Jami ({{ $qarzdorlik['soni'] }} ta fermer)</td>
                        <td class="text-end text-danger">{{ $som($qarzdorlik['jami']) }}</td><td></td></tr></tfoot>
                @endif
            </table>
            </div>
        </div>

        {{-- ===================== Hosil ===================== --}}
        <div class="tab-pane fade @if($bolim === 'hosil') show active @endif" id="tab-hosil" data-nomi="Hosil topshirish">
            @php($pq = $hosil['punkt_qarzi'])
            <p class="mb-2">
                {{ \Illuminate\Support\Carbon::parse($hosil['dan'])->format('d.m.Y') }} — {{ \Illuminate\Support\Carbon::parse($hosil['gacha'])->format('d.m.Y') }}:
                jami <b>{{ $t($hosil['jami']['miqdor']) }} t</b>,
                pullik <b class="text-success">{{ $t($hosil['jami']['pullik']) }} t</b>,
                qarz uzish uchun <b class="text-warning">{{ $t($hosil['jami']['qarz_uzish']) }} t</b>,
                summa <b>{{ $som($hosil['jami']['summa']) }} so'm</b>.
            </p>
            <table class="table table-sm table-bordered w-auto mb-3">
                <thead class="table-light"><tr><th>Punktlar bergan qarz</th><th class="text-end">Berilgan</th><th class="text-end">Hosil bilan uzilgan</th><th class="text-end">Qoldiq</th></tr></thead>
                <tr><td>Pulda, so'm</td><td class="text-end">{{ $som($pq['berilgan']) }}</td><td class="text-end">{{ $som($pq['uzildi']) }}</td>
                    <td class="text-end fw-bold {{ $pq['qoldiq'] > 0 ? 'text-danger' : '' }}">{{ $som($pq['qoldiq']) }}</td></tr>
                @if ($pq['berilgan_t'] > 0)
                    <tr><td>Hosil hisobida, tonna</td><td class="text-end">{{ $t($pq['berilgan_t']) }}</td><td class="text-end">{{ $t($pq['uzildi_t']) }}</td>
                        <td class="text-end fw-bold {{ $pq['qoldiq_t'] > 0 ? 'text-danger' : '' }}">{{ $t($pq['qoldiq_t']) }}</td></tr>
                @endif
            </table>

            <div class="row g-3">
                @foreach (['ekinlar' => 'Ekinlar bo\'yicha', 'sinflar' => 'Ekin va sinflar bo\'yicha', 'punktlar' => 'Punktlar bo\'yicha', 'kunlar' => 'Kunlar bo\'yicha'] as $k => $sarlavha)
                    @php($qq = collect($hosil[$k] ?? []))
                    <div class="col-xl-6">
                        <h6>{{ $sarlavha }}</h6>
                        <table class="table table-sm table-hover">
                            <thead class="table-light"><tr>
                                @if ($k === 'sinflar')<th>Ekin</th><th>Sinf</th>@else<th>{{ $k === 'kunlar' ? 'Sana' : ($k === 'punktlar' ? 'Punkt' : 'Ekin') }}</th>@endif
                                <th class="text-end">Jami, t</th><th class="text-end">Pullik</th><th class="text-end">Qarz uzish</th><th class="text-end">Summa</th><th class="text-end">Fermer</th></tr></thead>
                            <tbody>
                            @forelse ($qq as $r)
                                <tr>
                                    @if ($k === 'sinflar')
                                        <td>{{ $r['ekin'] }}</td><td>{{ $r['sinf'] ?? '—' }}</td>
                                    @else
                                        <td>{{ $k === 'kunlar' ? \Illuminate\Support\Carbon::parse($r['sana'])->format('d.m.Y') : ($r['punkt'] ?? $r['ekin']) }}</td>
                                    @endif
                                    <td class="text-end fw-semibold">{{ $t($r['miqdor']) }}</td><td class="text-end">{{ $t($r['pullik']) }}</td>
                                    <td class="text-end">{{ $t($r['qarz_uzish']) }}</td><td class="text-end">{{ $som($r['summa']) }}</td><td class="text-end">{{ $r['fermerlar'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-muted">Ma'lumot yo'q</td></tr>
                            @endforelse
                            </tbody>
                            @if ($qq->isNotEmpty())
                                <tfoot class="fw-bold table-light"><tr>
                                    <td @if($k === 'sinflar') colspan="2" @endif>Jami</td>
                                    <td class="text-end">{{ $t($qq->sum('miqdor')) }}</td><td class="text-end">{{ $t($qq->sum('pullik')) }}</td>
                                    <td class="text-end">{{ $t($qq->sum('qarz_uzish')) }}</td><td class="text-end">{{ $som($qq->sum('summa')) }}</td><td></td></tr></tfoot>
                            @endif
                        </table>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Faol bo'limdagi barcha jadvallarni CSV (Excel ochadi) qilib yuklab olish
function excelga() {
    const tab = document.querySelector('.tab-pane.active');
    const qatorlar = [];
    tab.querySelectorAll('h6, table').forEach(el => {
        if (el.tagName === 'H6') { qatorlar.push([el.innerText.trim()]); return; }
        el.querySelectorAll('tr').forEach(tr => {
            const q = [];
            tr.querySelectorAll('th, td').forEach(c => {
                q.push(c.innerText.replace(/\s+/g, ' ').trim());
                for (let i = 1; i < (c.colSpan || 1); i++) q.push('');
            });
            qatorlar.push(q);
        });
        qatorlar.push([]);
    });
    const csv = qatorlar.map(q => q.map(v => /[";\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v).join(';')).join('\r\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' }));
    a.download = (tab.dataset.nomi || 'hisobot') + '.csv';
    a.click();
}
</script>
@endpush
