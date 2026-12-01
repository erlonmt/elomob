<select name="origin_id" aria-label="Parada de origem" required>
    <option value="">Parada de origem</option>
    @foreach ($stops as $stop)
        <option value="{{ $stop->id }}" @selected($search?->origin_id === $stop->id)>{{ $stop->name }}</option>
    @endforeach
</select>
<select name="destination_id" aria-label="Parada de destino" required>
    <option value="">Parada de destino</option>
    @foreach ($stops as $stop)
        <option value="{{ $stop->id }}" @selected($search?->destination_id === $stop->id)>{{ $stop->name }}</option>
    @endforeach
</select>
<input type="datetime-local" name="departure_at" aria-label="Saída opcional no horário do Recife"
    value="{{ $search?->departure_at?->timezone(config('elomob.timezone'))->format('Y-m-d\TH:i') }}">
