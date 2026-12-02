@php
    $reports = fn (int $n) => $n === 1 ? '1 relato' : "{$n} relatos";
    $names = fn (array $stops) => collect($stops)->map(fn ($s) => "{$s['name']} ({$reports($s['reports'])})")->join(', ', ' e ');
@endphp

@if ($flood['avoided'] || $flood['on_route'] || $flood['endpoints'] || $best || $closing)
    <div class="trip-insights" role="status">
        @if ($flood['avoided'])
            <div class="insight insight-ok">
                <strong>Desviamos de alagamento.</strong>
                As rotas evitam {{ $names($flood['avoided']) }}, com alagamento relatado por passageiros.
            </div>
        @endif

        @if ($flood['on_route'])
            <div class="insight insight-danger">
                <strong>Atenção a alagamento no caminho.</strong>
                Não encontramos rota que evite {{ $names($flood['on_route']) }}. Confira a situação antes de sair.
            </div>
        @endif

        @if ($flood['endpoints'])
            <div class="insight insight-danger">
                <strong>Alagamento na origem ou no destino.</strong>
                Há relatos em {{ $names($flood['endpoints']) }}.
            </div>
        @endif

        @if ($best)
            <div class="insight insight-tip">
                <strong>Melhor hora para sair: {{ $best['leave_at']->format('H:i') }}.</strong>
                A viagem leva {{ $best['travel_minutes'] }} min, {{ $best['saved_minutes'] }} min a menos, com chegada às {{ $best['arrive_at']->format('H:i') }}.
            </div>
        @endif

        @foreach ($closing as $item)
            <div class="insight insight-warn">
                <strong>A linha {{ $item['line']->code }} encerra às {{ $item['ends_at'] }}.</strong>
                {{ $item['minutes_left'] === 0 ? 'Você pega a última viagem.' : "Você embarca {$item['minutes_left']} min antes do fim do serviço." }}
                Se atrasar, o trajeto muda.
            </div>
        @endforeach
    </div>

    @once
        <style>
            .trip-insights { display: flex; flex-direction: column; gap: 10px; margin-bottom: 28px; }
            .insight { padding: 14px 18px; border-radius: 14px; border: 1px solid; font-size: 15px; line-height: 1.5; color: #0f172a; }
            .insight strong { font-weight: 800; }
            .insight-ok { background: #ecfdf5; border-color: #a7f3d0; }
            .insight-danger { background: #fef2f2; border-color: #fecaca; }
            .insight-tip { background: #eff6ff; border-color: #bfdbfe; }
            .insight-warn { background: #fffbeb; border-color: #fde68a; }
        </style>
    @endonce
@endif
