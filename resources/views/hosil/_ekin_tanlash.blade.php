{{-- Ekin tanlash (sinf qatorlari bilan ishlaydi). $bosh — bo'sh variant matni (null — majburiy), $tanlangan --}}
<select name="ekin_turi_id" class="form-select form-select-sm sq-ekin" @if(! isset($bosh)) required @endif>
    <option value="">{{ $bosh ?? '— tanlang —' }}</option>
    @foreach (\App\Models\EkinTuri::royxat() as $et)
        <option value="{{ $et->id }}" data-sinflar="{{ json_encode($et->sinflar->map(fn ($s) => ['nomi' => $s->nomi, 'narx' => $s->narx])->values()) }}"
                @selected(($tanlangan ?? null) == $et->id)>{{ $et->nomi }}{{ $et->sinflar->isNotEmpty() ? ' (' . $et->sinflar->count() . ' sinf)' : '' }}</option>
    @endforeach
</select>
