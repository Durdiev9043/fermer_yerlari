{{-- Ekin turlari ma'lumotnomasidan (super admin yuritadi) --}}
<datalist id="ekinlar">
    @foreach (\App\Models\EkinTuri::nomlar() as $e)<option value="{{ $e }}"></option>@endforeach
</datalist>
