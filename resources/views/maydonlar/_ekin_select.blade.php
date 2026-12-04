{{-- Ekin tanlash: $nom (input nomi), $qiymat (joriy), $klass --}}
@php $royxat = \App\Models\EkinTuri::nomlar(); @endphp
<select name="{{ $nom }}" class="{{ $klass ?? 'form-select' }}">
    <option value="">— ekin tanlanmagan —</option>
    @if (filled($qiymat ?? null) && ! in_array($qiymat, $royxat, true))
        <option value="{{ $qiymat }}" selected>{{ $qiymat }}</option>
    @endif
    @foreach ($royxat as $e)
        <option value="{{ $e }}" @selected(($qiymat ?? null) === $e)>{{ $e }}</option>
    @endforeach
</select>
