<?php

namespace App\Services\Planning;

use Illuminate\Support\Facades\DB;

/**
 * Paradas com alagamento relatado recentemente pelos passageiros em
 * /participacao. O planejador evita passar por elas.
 */
class FloodAlerts
{
    /** @return array<int, int> id da parada => número de relatos no período */
    public function activeStops(): array
    {
        $days = max(1, (int) config('mobility.flood_alert_days'));
        $since = now(config('elomob.timezone'))->subDays($days - 1)->toDateString();

        return DB::table('mobility_feedback')
            ->where('kind', 'flood')
            ->where('reported_on', '>=', $since)
            ->whereNotNull('stop_id')
            ->groupBy('stop_id')
            ->havingRaw('COUNT(*) >= ?', [max(1, (int) config('mobility.flood_alert_min_reports'))])
            ->selectRaw('stop_id, COUNT(*) AS reports')
            ->pluck('reports', 'stop_id')
            ->map(fn ($reports) => (int) $reports)
            ->all();
    }
}
