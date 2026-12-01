<label class="trip-search-field">
    <span>Origem</span>
    <select name="origin_id" required>
        <option value="">Selecione a origem</option>
        @foreach ($stops as $stop)
            <option value="{{ $stop->id }}" @selected($search?->origin_id === $stop->id)>{{ $stop->name }}</option>
        @endforeach
    </select>
</label>
<label class="trip-search-field">
    <span>Destino</span>
    <select name="destination_id" required>
        <option value="">Selecione o destino</option>
        @foreach ($stops as $stop)
            <option value="{{ $stop->id }}" @selected($search?->destination_id === $stop->id)>{{ $stop->name }}</option>
        @endforeach
    </select>
</label>
<label class="trip-search-field">
    <span>Data <small>(opcional)</small></span>
    <input type="datetime-local" name="departure_at" title="Horário do Recife"
        value="{{ $search?->departure_at?->timezone(config('elomob.timezone'))->format('Y-m-d\TH:i') }}">
</label>
