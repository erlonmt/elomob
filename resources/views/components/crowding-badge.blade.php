@props(['forecast'])

{{-- Selo de lotação prevista. $forecast: ['level' => full|busy|calm, 'label' => ..., 'hour' => int] --}}
@if ($forecast)
    @php
        $colors = [
            'full' => 'background:#fef2f2;color:#b91c1c;',
            'busy' => 'background:#fffbeb;color:#b45309;',
            'calm' => 'background:#ecfdf5;color:#047857;',
        ];
    @endphp
    <span title="Previsão pelos registros de lotação desta linha por volta das {{ $forecast['hour'] }}h"
          style="display:inline-block;padding:4px 12px;border-radius:999px;font-size:13px;font-weight:700;{{ $colors[$forecast['level']] }}">
        {{ $forecast['label'] }} às {{ $forecast['hour'] }}h
    </span>
@endif
