{{-- Bitta topshiriq (fermer kartochkasida) --}}
<div class="border rounded p-2 mb-2 {{ $t->bajarildi ? 'bg-light' : ($t->holat() === 'muddati_otgan' ? 'border-danger' : '') }}">
    <div class="d-flex justify-content-between gap-2">
        <div class="{{ $t->bajarildi ? 'text-muted' : 'fw-semibold' }}">{{ $t->matn }}</div>
        <span class="badge bg-{{ $t->holatRangi() }} align-self-start">{{ $t->holatNomi() }}</span>
    </div>
    <div class="small text-muted mt-1">
        {{ $t->berilgan_sana->format('d.m.Y') }}@if($t->beruvchi) · {{ $t->beruvchi }}@endif
        @if ($t->muddat) · muddat: <b>{{ $t->muddat->format('d.m.Y') }}</b>@endif
        @if ($t->user) · kiritdi: {{ $t->user->name }}@endif
        @if ($t->bajarildi && $t->bajarilgan_sana) · bajarildi: {{ $t->bajarilgan_sana->format('d.m.Y') }}@endif
    </div>
    @if ($t->natija)<div class="small mt-1"><span class="text-muted">Natija:</span> {{ $t->natija }}</div>@endif

    <div class="mt-2 d-flex gap-2 flex-wrap">
        @can('fermer.tahrir')
            <form method="POST" action="{{ route('topshiriqlar.holat', $t) }}" class="d-flex gap-2 flex-wrap"
                  @unless($t->bajarildi) onsubmit="const n = prompt('Natija (ixtiyoriy):', ''); if (n === null) return false; this.natija.value = n;" @endunless>
                @csrf
                <input type="hidden" name="bajarildi" value="{{ $t->bajarildi ? 0 : 1 }}">
                <input type="hidden" name="natija" value="">
                <button class="btn btn-sm {{ $t->bajarildi ? 'btn-outline-secondary' : 'btn-success' }}">
                    {{ $t->bajarildi ? 'Qayta ochish' : 'Bajarildi' }}
                </button>
            </form>
        @endcan
        @can('ochirish')
            <form method="POST" action="{{ route('topshiriqlar.destroy', $t) }}" onsubmit="return confirm('Topshiriqni o\'chirasizmi?')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger">O'chirish</button>
            </form>
        @endcan
    </div>
</div>
