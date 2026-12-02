<?php

namespace App\Services\Planning;

use App\Enums\RouteCriterion;

/**
 * Compara saídas próximas para sugerir a melhor hora de sair e avisa quando
 * uma linha do trajeto está perto de encerrar o serviço.
 */
class DepartureAdvisor
{
    /** Só sugere outra hora quando ela economiza pelo menos estes minutos. */
    private const MIN_SAVING_MINUTES = 5;

    /** Avisa quando a linha encerra até estes minutos depois do embarque. */
    private const CLOSING_WARNING_MINUTES = 60;

    public function __construct(private readonly RoutePlanner $planner) {}

    /**
     * @return array{best_departure: array{leave_at: string, travel_minutes: int, saved_minutes: int}|null, closing_lines: list<array{line_id: int, ends_at: string, minutes_left: int}>}
     */
    public function advise(Network $network, int $originId, int $destinationId, PlanningOptions $options): array
    {
        $now = $this->planner->plan($network, $originId, $destinationId, RouteCriterion::Fastest, $options);

        if ($now === null) {
            return ['best_departure' => null, 'closing_lines' => []];
        }

        return [
            'best_departure' => $this->bestDeparture($network, $originId, $destinationId, $options, $now),
            'closing_lines' => $this->closingLines($network, $options, $now),
        ];
    }

    private function bestDeparture(Network $network, int $originId, int $destinationId, PlanningOptions $options, PlannedRoute $now): ?array
    {
        $window = (int) config('elomob.departure_window_minutes', 60);
        $step = (int) config('elomob.departure_step_minutes', 10);
        $best = null;

        for ($offset = $step; $offset <= $window; $offset += $step) {
            $departure = $options->departure->addMinutes($offset);
            $route = $this->planner->plan($network, $originId, $destinationId, RouteCriterion::Fastest, $options->with(departure: $departure));

            if ($route !== null && $route->totalMinutes < ($best['travel_minutes'] ?? $now->totalMinutes)) {
                $best = ['leave_at' => $departure->toIso8601String(), 'travel_minutes' => $route->totalMinutes];
            }
        }

        if ($best === null || $now->totalMinutes - $best['travel_minutes'] < self::MIN_SAVING_MINUTES) {
            return null;
        }

        return [...$best, 'saved_minutes' => $now->totalMinutes - $best['travel_minutes']];
    }

    /** @return list<array{line_id: int, ends_at: string, minutes_left: int}> */
    private function closingLines(Network $network, PlanningOptions $options, PlannedRoute $route): array
    {
        $elapsed = 0;
        $warnings = [];

        foreach ($route->steps as $step) {
            $lineId = $network->connection($step['connection_id'])['line'];
            $boardingClock = ($options->departureMinuteOfDay() + $elapsed + $step['wait_minutes'] + $step['transfer_minutes']) % 1440;
            $elapsed += $step['minutes'];

            if ($lineId === null || isset($warnings[$lineId])) {
                continue;
            }

            $endsAt = $network->line($lineId)['ends_at'];
            $minutesLeft = $endsAt - $boardingClock;

            if ($minutesLeft >= 0 && $minutesLeft <= self::CLOSING_WARNING_MINUTES) {
                $warnings[$lineId] = [
                    'line_id' => $lineId,
                    'ends_at' => sprintf('%02d:%02d', intdiv($endsAt, 60), $endsAt % 60),
                    'minutes_left' => $minutesLeft,
                ];
            }
        }

        return array_values($warnings);
    }
}
