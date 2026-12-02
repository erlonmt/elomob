<?php

namespace App\Services;

use App\Models\Itinerary;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Lotação prevista de cada embarque, a partir dos registros operacionais do
 * painel de gestão (mobility_observations) na mesma linha e faixa horária.
 */
class CrowdingForecast
{
    public const FULL = 'full';

    public const BUSY = 'busy';

    public const CALM = 'calm';

    /**
     * Nível previsto por etapa do itinerário (sequência => nível), só para as
     * etapas em linha que têm registros suficientes.
     *
     * @return array<int, array{level: string, label: string, hour: int, samples: int}>
     */
    public function forItinerary(Itinerary $itinerary, CarbonInterface $departure): array
    {
        $boardings = [];
        $previousLine = null;
        $clock = $departure->copy()->timezone(config('elomob.timezone'));

        foreach ($itinerary->steps as $step) {
            $lineId = $step->connection->line_id;
            $boardsHere = $lineId !== null && $lineId !== $previousLine;
            $previousLine = $lineId;

            if ($boardsHere) {
                $boardingAt = $clock->copy()->addMinutes($step->wait_minutes + $step->transfer_minutes);
                $boardings[$step->sequence] = ['line_id' => $lineId, 'hour' => (int) $boardingAt->format('G')];
            }

            $clock = $clock->copy()->addMinutes($step->minutes);
        }

        if ($boardings === []) {
            return [];
        }

        $stats = $this->stats(array_unique(array_column($boardings, 'line_id')));
        $forecast = [];

        foreach ($boardings as $sequence => $boarding) {
            $row = $stats["{$boarding['line_id']}:{$boarding['hour']}"] ?? null;

            if ($row !== null) {
                $forecast[$sequence] = [...$this->classify($row), 'hour' => $boarding['hour'], 'samples' => $row['samples']];
            }
        }

        return $forecast;
    }

    /** O nível mais cheio entre as etapas, ou null sem dados. */
    public static function worst(array $forecast): ?array
    {
        $rank = [self::CALM => 0, self::BUSY => 1, self::FULL => 2];
        $worst = null;

        foreach ($forecast as $item) {
            if ($worst === null || $rank[$item['level']] > $rank[$worst['level']]) {
                $worst = $item;
            }
        }

        return $worst;
    }

    /** @return array<string, array{samples: int, overloaded_share: float, load_ratio: float}> */
    private function stats(array $lineIds): array
    {
        $since = now(config('elomob.timezone'))->subDays((int) config('mobility.crowding_window_days', 30))->toDateString();

        return DB::table('mobility_observations')
            ->whereIn('line_id', $lineIds)
            ->where('service_date', '>=', $since)
            ->where('trips_operated', '>', 0)
            ->groupBy('line_id', 'hour')
            ->havingRaw('COUNT(*) >= ?', [(int) config('mobility.crowding_min_samples', 3)])
            ->select('line_id', 'hour')
            ->selectRaw('COUNT(*) AS samples')
            ->selectRaw('SUM(CASE WHEN peak_load > vehicle_capacity THEN 1 ELSE 0 END) AS overloaded')
            ->selectRaw('AVG(1.0 * peak_load / vehicle_capacity) AS load_ratio')
            ->get()
            ->mapWithKeys(fn ($row) => ["{$row->line_id}:{$row->hour}" => [
                'samples' => (int) $row->samples,
                'overloaded_share' => $row->overloaded / $row->samples,
                'load_ratio' => (float) $row->load_ratio,
            ]])
            ->all();
    }

    /** @return array{level: string, label: string} */
    private function classify(array $row): array
    {
        return match (true) {
            $row['overloaded_share'] >= 0.5 => ['level' => self::FULL, 'label' => 'Costuma lotar'],
            $row['load_ratio'] >= 0.75 || $row['overloaded_share'] > 0 => ['level' => self::BUSY, 'label' => 'Movimentado'],
            default => ['level' => self::CALM, 'label' => 'Costuma ter lugar'],
        };
    }
}
