@extends('layouts.site')

@section('title', 'Detalhes da viagem')

@php
    $search = $itinerary->tripSearch;
    $brl = fn (int $cents) => $cents === 0 ? 'Grátis' : 'R$ '.number_format($cents / 100, 2, ',', '.');
    $duration = fn (int $min) => $min >= 60 ? intdiv($min, 60).' h '.str_pad($min % 60, 2, '0', STR_PAD_LEFT).' min' : $min.' min';
    $distance = fn (int $m) => $m >= 1000 ? number_format($m / 1000, 1, ',', '.').' km' : $m.' m';
    $directions = fn ($stop) => 'https://www.google.com/maps/dir/?'.http_build_query(['api' => 1, 'destination' => $stop->latitude.','.$stop->longitude, 'travelmode' => 'walking']);
    $accent = match ($itinerary->criterion->value) {
        'fastest' => '#2563eb', 'cheapest' => '#10b981', 'transfers' => '#f59e0b', default => '#8b5cf6',
    };
    $departureField = $search->departure_at?->timezone(config('elomob.timezone'))->format('Y-m-d\TH:i');
    $arrival = $timeline === [] ? null : end($timeline)['arrives_at'];
@endphp

@section('content')
    <style>
        .trip-page { width: min(100% - 32px, 880px); margin: 40px auto 80px; color: #0f172a; }

        .trip-nav { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 24px; }
        .btn-ghost, .btn-primary, .btn-choose {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 12px 20px; border-radius: 12px; font-weight: 700; font-size: 15px;
            text-decoration: none; cursor: pointer; font-family: inherit; border: 0;
        }
        .btn-ghost { background: #fff; color: #0f172a; border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05); }
        .btn-ghost:hover { border-color: #93c5fd; color: #1d4ed8; }
        .btn-primary { background: #2563eb; color: #fff; box-shadow: 0 6px 16px rgba(37, 99, 235, 0.3); }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-choose { width: 100%; background: #eff6ff; color: #1d4ed8; padding: 10px 16px; }
        .btn-choose:hover { background: #2563eb; color: #fff; }

        .trip-hero { background: #fff; border: 1px solid #e2e8f0; border-left: 6px solid var(--accent); border-radius: 20px; padding: 28px; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.04); margin-bottom: 24px; }
        .trip-criterion { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 13px; font-weight: 800; background: color-mix(in srgb, var(--accent) 12%, #fff); color: var(--accent); }
        .trip-hero h1 { font-size: clamp(26px, 5vw, 36px); font-weight: 900; letter-spacing: -1px; line-height: 1.15; margin: 12px 0 20px; }
        .trip-hero h1 span { color: #94a3b8; font-weight: 700; }
        .trip-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 12px; margin: 0 0 22px; }
        .trip-stats div { background: #f8fafc; border-radius: 14px; padding: 12px 14px; }
        .trip-stats dt { font-size: 13px; color: #64748b; font-weight: 600; }
        .trip-stats dd { margin: 2px 0 0; font-size: 20px; font-weight: 900; }

        .trip-section { background: #fff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 28px; margin-bottom: 24px; }
        .trip-section h2 { font-size: 22px; font-weight: 900; letter-spacing: -0.5px; margin: 0 0 6px; }
        .trip-section > p { color: #64748b; margin: 0 0 20px; }

        .trip-timeline { list-style: none; margin: 20px 0 0; padding: 0; }
        .trip-leg { display: grid; grid-template-columns: 56px 22px 1fr; gap: 0 12px; }
        .trip-leg time { font-weight: 800; font-size: 15px; padding-top: 2px; }
        .trip-rail { display: flex; flex-direction: column; align-items: center; }
        .trip-rail i { width: 16px; height: 16px; border-radius: 50%; border: 4px solid #fff; box-shadow: 0 0 0 2px var(--mode); background: var(--mode); margin-top: 3px; }
        .trip-rail b { flex: 1; width: 4px; background: var(--mode); border-radius: 4px; margin: 4px 0; opacity: 0.35; }
        .trip-leg-body { padding-bottom: 24px; }
        .trip-leg-title { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-weight: 800; }
        .trip-line { padding: 2px 10px; border-radius: 8px; font-size: 13px; font-weight: 800; color: #fff; background: var(--mode); }
        .trip-leg-route { color: #334155; margin-top: 4px; }
        .trip-leg-meta { color: #64748b; font-size: 14px; margin-top: 4px; }
        .trip-leg-extra { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 8px; }
        .trip-end { display: grid; grid-template-columns: 56px 22px 1fr; gap: 0 12px; font-weight: 800; }
        .trip-end i { width: 16px; height: 16px; border-radius: 4px; background: #0f172a; margin: 3px auto 0; }

        .boarding-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 14px; }
        .boarding-card { border: 1px solid #e2e8f0; border-radius: 16px; padding: 16px; display: flex; flex-direction: column; gap: 10px; }
        .boarding-card.is-current { border-color: #93c5fd; background: #f8fbff; }
        .boarding-card strong { font-size: 16px; }
        .boarding-card small { color: #64748b; }
        .boarding-tag { align-self: flex-start; font-size: 12px; font-weight: 800; color: #1d4ed8; background: #dbeafe; padding: 2px 10px; border-radius: 999px; }
        .boarding-card form { margin: 0; }

        @media (max-width: 560px) {
            .trip-hero, .trip-section { padding: 20px; }
            .trip-leg, .trip-end { grid-template-columns: 46px 18px 1fr; }
        }
    </style>

    <main class="trip-page" style="--accent: {{ $accent }};">
        <div class="trip-nav" role="group" aria-label="Ações">
            <a href="{{ route('resultados') }}" class="btn-ghost">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                Nova busca
            </a>
            <a href="{{ route('historico') }}" class="btn-ghost">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></svg>
                Meu histórico
            </a>
        </div>

        <section class="trip-hero">
            <span class="trip-criterion">{{ $itinerary->criterion->label() }}</span>
            <h1>{{ $search->origin->name }} <span>→</span> {{ $search->destination->name }}</h1>

            <dl class="trip-stats">
                <div><dt>Tempo total</dt><dd>{{ $duration($itinerary->total_minutes) }}</dd></div>
                <div><dt>Você paga</dt><dd>{{ $brl($itinerary->total_cost_cents) }}</dd></div>
                <div><dt>Trocas</dt><dd>{{ $itinerary->transfers }}</dd></div>
                <div><dt>Chegada</dt><dd>{{ $arrival?->format('H:i') ?? '—' }}</dd></div>
            </dl>

            <a href="{{ $directions($search->origin) }}" target="_blank" rel="noopener" class="btn-primary">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                Como chegar a {{ $search->origin->name }}
            </a>
        </section>

        <x-trip-insights :search="$search" />

        <section class="trip-section">
            <h2>Seu trajeto</h2>
            <p>Horários estimados pela frequência das linhas, no horário do Recife.</p>

            <ol class="trip-timeline">
                @foreach ($timeline as $leg)
                    <li class="trip-leg" style="--mode: {{ $leg['mode']->color }};">
                        <time>{{ $leg['starts_at']->format('H:i') }}</time>
                        <div class="trip-rail" aria-hidden="true"><i></i><b></b></div>
                        <div class="trip-leg-body">
                            <div class="trip-leg-title">
                                {{ $leg['mode']->name }}
                                @if ($leg['line'])
                                    <span class="trip-line">{{ $leg['line']->code }}</span>
                                @endif
                            </div>
                            <div class="trip-leg-route">{{ $leg['from']->name }} → {{ $leg['to']->name }}</div>
                            <div class="trip-leg-meta">
                                {{ $duration($leg['ride_minutes']) }} · {{ $distance($leg['distance_meters']) }}
                                @if ($leg['stops'] > 1) · {{ $leg['stops'] }} paradas @endif
                                @if ($leg['wait_minutes'] > 0) · espera de {{ $leg['wait_minutes'] }} min @endif
                                @if ($leg['transfer_minutes'] > 0) · integração de {{ $leg['transfer_minutes'] }} min @endif
                                · {{ $leg['fare_integrated'] ? 'tarifa integrada' : $brl($leg['cost_cents']) }}
                            </div>
                            <div class="trip-leg-extra">
                                <x-crowding-badge :forecast="$leg['crowding']" />
                                @if ($leg['line'])
                                    <x-stop-directions :stop="$leg['from']" :label="'Embarque em '.$leg['from']->name" />
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
                @if ($arrival)
                    <li class="trip-end">
                        <time>{{ $arrival->format('H:i') }}</time>
                        <i aria-hidden="true"></i>
                        <span>Chegada em {{ $search->destination->name }}</span>
                    </li>
                @endif
            </ol>
        </section>

        @if ($boarding)
            <section class="trip-section" id="embarque">
                <h2>Onde você vai pegar o ônibus?</h2>
                <p>A linha {{ $boarding['line']->code }} também passa por estas paradas. Escolha onde quer embarcar e recalculamos o trajeto a partir dela.</p>

                <div class="boarding-grid">
                    @foreach ($boarding['options'] as $option)
                        <article class="boarding-card {{ $option['current'] ? 'is-current' : '' }}">
                            @if ($option['current'])
                                <span class="boarding-tag">Embarque deste trajeto</span>
                            @endif
                            <strong>{{ $option['stop']->name }}</strong>
                            <small>
                                {{ $option['stop']->address }}
                                @unless ($option['current']) · a {{ $distance($option['distance_meters']) }} do embarque atual @endunless
                            </small>
                            <x-stop-directions :stop="$option['stop']" />
                            @unless ($option['current'])
                                <form method="POST" action="{{ route('resultados.search') }}">
                                    @csrf
                                    <input type="hidden" name="origin_id" value="{{ $option['stop']->id }}">
                                    <input type="hidden" name="destination_id" value="{{ $search->destination_id }}">
                                    @if ($departureField)
                                        <input type="hidden" name="departure_at" value="{{ $departureField }}">
                                    @endif
                                    <button type="submit" class="btn-choose">Embarcar aqui</button>
                                </form>
                            @endunless
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </main>
@endsection
