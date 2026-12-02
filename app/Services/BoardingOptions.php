<?php

namespace App\Services;

use App\Models\Stop;
use Illuminate\Support\Facades\DB;

/**
 * Paradas onde dá para pegar a mesma linha do primeiro embarque do trajeto,
 * para a pessoa escolher a que for mais conveniente.
 */
class BoardingOptions
{
    private const LIMIT = 6;

    /**
     * @param  list<array<string, mixed>>  $timeline  etapas de ItineraryTimeline::build
     * @return array{line: \App\Models\Line, current: Stop, options: list<array{stop: Stop, distance_meters: int, current: bool}>}|null
     */
    public function forTimeline(array $timeline, int $destinationId): ?array
    {
        $firstRide = collect($timeline)->first(fn (array $segment) => $segment['line'] !== null);

        if ($firstRide === null) {
            return null;
        }

        $current = $firstRide['from'];
        $excluded = [$firstRide['to']->id, $destinationId];

        $stopIds = DB::table('connections')->where('line_id', $firstRide['line_id'])->pluck('from_stop_id')
            ->merge(DB::table('connections')->where('line_id', $firstRide['line_id'])->pluck('to_stop_id'))
            ->unique()
            ->reject(fn ($id) => in_array((int) $id, $excluded, true));

        $options = Stop::whereIn('id', $stopIds)->get()
            ->map(fn (Stop $stop) => [
                'stop' => $stop,
                'distance_meters' => self::distanceMeters($current, $stop),
                'current' => $stop->id === $current->id,
            ])
            ->sortBy('distance_meters')
            ->take(self::LIMIT)
            ->values()
            ->all();

        return count($options) > 1 ? ['line' => $firstRide['line'], 'current' => $current, 'options' => $options] : null;
    }

    /** Distância em linha reta (haversine), arredondada em metros. */
    public static function distanceMeters(Stop $a, Stop $b): int
    {
        $rad = M_PI / 180;
        $dLat = ($b->latitude - $a->latitude) * $rad;
        $dLng = ($b->longitude - $a->longitude) * $rad;
        $h = sin($dLat / 2) ** 2 + cos($a->latitude * $rad) * cos($b->latitude * $rad) * sin($dLng / 2) ** 2;

        return (int) round(2 * 6371000 * asin(min(1, sqrt($h))));
    }
}
