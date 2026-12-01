<div class="mb-3">
    <label class="form-label">Tuman</label>
    <select name="tuman_id" class="form-select" required>
        @if ($tumanlar->count() > 1)<option value="">— tanlang —</option>@endif
        @foreach ($tumanlar as $t)
            <option value="{{ $t->id }}" @selected(old('tuman_id') == $t->id)>{{ $t->nomi }}</option>
        @endforeach
    </select>
</div>
