<?php

namespace App\Support;

use App\Models\Itinerary;
use Carbon\CarbonInterface;

/**
 * Etapas de um itinerário como o passageiro enxerga: trechos seguidos na mesma
 * linha viram uma etapa só, com horário de embarque e de chegada.
 */
final class ItineraryTimeline
{
    /**
     * @param  array<int, array<string, mixed>>  $crowding  sequência da etapa => previsão de lotação
     * @return list<array<string, mixed>>
     */
    public static function build(Itinerary $itinerary, CarbonInterface $departure, array $crowding = []): array
    {
        $clock = $departure->copy()->timezone(config('elomob.timezone'));
        $segments = [];

        foreach ($itinerary->steps as $step) {
            $connection = $step->connection;
            $lineId = $connection->line_id;
            $last = $segments === [] ? null : array_key_last($segments);

            $startsAt = $clock->copy()->addMinutes($step->wait_minutes + $step->transfer_minutes);
            $clock = $clock->copy()->addMinutes($step->minutes);

            if ($last !== null && $lineId !== null && $segments[$last]['line_id'] === $lineId) {
                $segments[$last]['to'] = $connection->toStop;
                $segments[$last]['arrives_at'] = $clock;
                $segments[$last]['ride_minutes'] += $step->minutes - $step->wait_minutes - $step->transfer_minutes;
                $segments[$last]['distance_meters'] += $step->distance_meters;
                $segments[$last]['cost_cents'] += $step->cost_cents;
                $segments[$last]['stops']++;

                continue;
            }

            $segments[] = [
                'line_id' => $lineId,
                'line' => $connection->line,
                'mode' => $connection->transportMode,
                'from' => $connection->fromStop,
                'to' => $connection->toStop,
                'starts_at' => $startsAt,
                'arrives_at' => $clock,
                'ride_minutes' => $step->minutes - $step->wait_minutes - $step->transfer_minutes,
                'wait_minutes' => $step->wait_minutes,
                'transfer_minutes' => $step->transfer_minutes,
                'distance_meters' => $step->distance_meters,
                'cost_cents' => $step->cost_cents,
                'fare_integrated' => $step->fare_integrated,
                'stops' => 1,
                'crowding' => $crowding[$step->sequence] ?? null,
            ];
        }

        return $segments;
    }
}
