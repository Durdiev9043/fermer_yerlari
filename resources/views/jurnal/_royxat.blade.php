@php
    $nomlar = [
        'kontur_raqami' => 'Kontur raqami', 'tuman_id' => 'Tuman', 'massiv' => 'Massiv', 'fermer_id' => 'Fermer',
        'ekin_turi' => 'Ekin', 'hujjat_maydon_ga' => 'Hujjat maydoni', 'maydon_ga' => 'Maydon', 'ijara_boshi' => 'Ijara boshi',
        'ijara_oxiri' => 'Ijara oxiri', 'izoh' => 'Izoh', 'chegara' => 'Chegara', 'nomi' => 'Nomi', 'stir' => 'STIR',
        'rahbar' => 'Rahbar', 'telefon' => 'Telefon', 'name' => 'F.I.Sh.', 'login' => 'Login', 'rol' => 'Rol',
        'faol' => 'Faol', 'password' => 'Parol', 'email' => 'E-pochta',
        'soliq_qarzi' => 'Soliq qarzi', 'soliq_qarzi_sana' => 'Qarz sanasi', 'yil' => 'Yil', 'korsatkich' => 'Ko\'rsatkich',
        'birlik' => 'Birlik', 'reja' => 'Reja', 'bajarildi' => 'Bajarildi', 'matn' => 'Matn', 'muddat' => 'Muddat',
        'natija' => 'Natija', 'fermer' => 'Fermer', 'beruvchi' => 'Kim bergan',
        'toifa_id' => 'Toifa', 'yonalishlar' => 'Yo\'nalishlar', 'viloyat_id' => 'Viloyat', 'rang' => 'Rang', 'tartib' => 'Tartib',
    ];
    $qiymat = fn ($v) => $v === null || $v === '' ? '∅' : (is_bool($v) ? ($v ? 'ha' : "yo'q") : (is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)));
@endphp

<div class="table-responsive">
<table class="table table-sm mb-0">
    <thead><tr>
        <th>Vaqt</th><th>Foydalanuvchi</th><th>Amal</th>
        @unless($qisqa)<th>Obyekt</th>@endunless
        <th>Tafsilot</th>
    </tr></thead>
    <tbody>
    @forelse ($amallar as $a)
        <tr>
            <td class="text-nowrap small">{{ $a->created_at?->format('d.m.Y H:i') }}</td>
            <td class="small">{{ $a->user?->name ?? '—' }}</td>
            <td><span class="badge bg-light text-dark border">{{ \App\Models\Amal::AMALLAR[$a->amal] ?? $a->amal }}</span></td>
            @unless($qisqa)
                <td class="small">
                    {{ \App\Models\Amal::OBYEKTLAR[$a->obyekt] ?? $a->obyekt }}:
                    @if ($a->obyekt === 'YerMaydoni' && $a->obyekt_id)
                        <a href="{{ route('maydonlar.edit', $a->obyekt_id) }}">{{ $a->nomi }}</a>
                    @elseif (in_array($a->obyekt, ['Fermer'], true) && $a->obyekt_id)
                        <a href="{{ route('fermerlar.show', $a->obyekt_id) }}">{{ $a->nomi }}</a>
                    @else
                        {{ $a->nomi }}
                    @endif
                </td>
            @endunless
            <td class="small">
                @foreach ((array) $a->tafsilot as $k => $v)
                    <div>
                        <span class="text-muted">{{ $nomlar[$k] ?? $k }}:</span>
                        @if (is_array($v) && array_is_list($v) && count($v) === 2)
                            {{ $qiymat($v[0]) }} → <b>{{ $qiymat($v[1]) }}</b>
                        @else
                            {{ $qiymat($v) }}
                        @endif
                    </div>
                @endforeach
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-muted">Yozuvlar yo'q</td></tr>
    @endforelse
    </tbody>
</table>
</div>
