<label class="trip-search-field">
    <span>Origem</span>
    <select name="origin_id" required>
        <option value="">Selecione a origem</option>
        @foreach ($stops as $stop)
            <option value="{{ $stop->id }}" @selected($search?->origin_id === $stop->id)>{{ $stop->name }}</option>
        @endforeach
    </select>
    <button type="button" class="nearby-stop-button" data-nearby-stop
            data-endpoint="{{ url('/api/stops') }}" data-radius="{{ config('elomob.nearby_max_radius_meters') }}"
            @if (config('services.google_maps.embed_key')) data-embed-key="{{ config('services.google_maps.embed_key') }}" @endif>
        Usar minha localização
    </button>
    <small class="nearby-stop-status" aria-live="polite"></small>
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
@once
    <style>
        .nearby-stop-button { margin-top: 6px; padding: 0; background: none; border: 0; color: #2563eb; font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; text-align: left; }
        .nearby-stop-button:hover { text-decoration: underline; }
        .nearby-stop-button:disabled { color: #94a3b8; cursor: wait; text-decoration: none; }
        .nearby-stop-status { display: block; margin-top: 2px; color: #64748b; font-size: 13px; }
        .nearby-stop-status a { color: #2563eb; font-weight: 700; }
        .nearby-stop-map { width: 100%; max-width: 1000px; margin: 12px auto 0; background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
        .nearby-stop-map header { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 16px; font-weight: 700; color: #0f172a; }
        .nearby-stop-map button { background: none; border: 0; font-size: 22px; line-height: 1; cursor: pointer; color: #64748b; }
        .nearby-stop-map iframe { display: block; width: 100%; height: 320px; border: 0; }
    </style>
    <script>
        // Escolhe como origem a parada mais próxima da localização do aparelho e
        // oferece a rota a pé até ela no Google Maps. A posição vai só para a
        // busca de paradas próximas e para o Google Maps, e não é guardada.
        const walkingDirections = (from, stop) => 'https://www.google.com/maps/dir/?' + new URLSearchParams({
            api: '1', origin: `${from.latitude},${from.longitude}`,
            destination: `${stop.latitude},${stop.longitude}`, travelmode: 'walking',
        });

        const showMap = (button, from, stop) => {
            const form = button.closest('form');
            form.parentElement.querySelector('.nearby-stop-map')?.remove();
            if (!button.dataset.embedKey || !form) return;

            const panel = document.createElement('section');
            panel.className = 'nearby-stop-map';
            panel.setAttribute('aria-label', 'Rota a pé até a parada mais próxima');
            const src = 'https://www.google.com/maps/embed/v1/directions?' + new URLSearchParams({
                key: button.dataset.embedKey, origin: `${from.latitude},${from.longitude}`,
                destination: `${stop.latitude},${stop.longitude}`, mode: 'walking', language: 'pt-BR', region: 'BR',
            });
            panel.innerHTML = '<header><span></span><button type="button" aria-label="Fechar mapa">×</button></header><iframe loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>';
            panel.querySelector('span').textContent = `A pé até ${stop.name}`;
            panel.querySelector('iframe').src = src;
            panel.querySelector('iframe').title = `Mapa da rota a pé até ${stop.name}`;
            panel.querySelector('button').addEventListener('click', () => panel.remove());
            form.after(panel);
        };

        document.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-nearby-stop]');
            if (!button) return;

            const field = button.closest('label');
            const select = field.querySelector('select[name="origin_id"]');
            const status = field.querySelector('.nearby-stop-status');
            const say = (text) => { status.textContent = text; };

            if (!navigator.geolocation) return say('Seu navegador não informa a localização.');

            button.disabled = true;
            say('Buscando sua localização…');

            navigator.geolocation.getCurrentPosition(async ({ coords }) => {
                try {
                    const params = new URLSearchParams({ lat: coords.latitude.toFixed(5), lng: coords.longitude.toFixed(5), radius: button.dataset.radius });
                    const response = await fetch(`${button.dataset.endpoint}?${params}`, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error();
                    const nearest = (await response.json()).data[0];

                    if (!nearest) {
                        say('Nenhuma parada num raio de ' + (button.dataset.radius / 1000) + ' km.');
                    } else {
                        select.value = String(nearest.id);
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        say(`Parada mais próxima: ${nearest.name}, a ${nearest.distance_meters} m a pé. `);
                        const link = document.createElement('a');
                        link.href = walkingDirections(coords, nearest);
                        link.target = '_blank';
                        link.rel = 'noopener';
                        link.textContent = 'Como chegar (Google Maps)';
                        status.append(link);
                        showMap(button, coords, nearest);
                    }
                } catch {
                    say('Não foi possível buscar as paradas próximas.');
                } finally {
                    button.disabled = false;
                }
            }, (error) => {
                button.disabled = false;
                say(error.code === error.PERMISSION_DENIED ? 'Permita o acesso à localização para usar esta opção.' : 'Não foi possível obter sua localização.');
            }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 });
        });
    </script>
@endonce
<label class="trip-search-field">
    <span>Data <small>(opcional)</small></span>
    <input type="datetime-local" name="departure_at" title="Horário do Recife"
        value="{{ $search?->departure_at?->timezone(config('elomob.timezone'))->format('Y-m-d\TH:i') }}">
</label>
