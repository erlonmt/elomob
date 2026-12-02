@props(['stop', 'label' => 'Como chegar'])

{{--
    Link para a rota a pé até uma parada no Google Maps, saindo de onde a
    pessoa estiver (sem origem, o Google Maps usa a localização do aparelho).
    Não precisa de chave de API.
--}}
<a href="https://www.google.com/maps/dir/?{{ http_build_query(['api' => 1, 'destination' => $stop->latitude.','.$stop->longitude, 'travelmode' => 'walking']) }}"
   target="_blank" rel="noopener"
   style="display:inline-flex;align-items:center;gap:6px;color:#2563eb;font-weight:700;font-size:14px;text-decoration:none;"
   {{ $attributes }}>
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
    {{ $label }} <span style="font-weight:500;color:#64748b;">(Google Maps)</span>
</a>
