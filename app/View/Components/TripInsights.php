<?php

namespace App\View\Components;

use App\Models\Line;
use App\Models\TripSearch;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Avisos de uma busca: desvio de alagamentos, melhor hora para sair e linhas
 * perto de encerrar o serviço.
 */
class TripInsights extends Component
{
    public function __construct(public TripSearch $search) {}

    public function render(): View
    {
        $insights = $this->search->insights ?? [];
        $timezone = config('elomob.timezone');

        $best = $insights['best_departure'] ?? null;
        if ($best !== null) {
            $leaveAt = CarbonImmutable::parse($best['leave_at'])->timezone($timezone);
            $best = [...$best, 'leave_at' => $leaveAt, 'arrive_at' => $leaveAt->addMinutes($best['travel_minutes'])];
        }

        $closing = $insights['closing_lines'] ?? [];
        $lines = $closing === [] ? collect() : Line::whereIn('id', array_column($closing, 'line_id'))->get(['id', 'code', 'name'])->keyBy('id');

        return view('components.trip-insights', [
            'flood' => $this->search->floodWarnings(),
            'best' => $best,
            'closing' => array_values(array_filter(array_map(
                fn (array $item) => isset($lines[$item['line_id']]) ? [...$item, 'line' => $lines[$item['line_id']]] : null,
                $closing,
            ))),
        ]);
    }
}
