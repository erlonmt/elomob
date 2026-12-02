<?php

namespace App\Services\Planning;

use App\Enums\AccessibilityNeed;
use App\Enums\RouteCriterion;
use App\Exceptions\NoRouteFoundException;
use App\Models\TripSearch;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Resolve as opções de uma busca, calcula um itinerário por critério e salva
 * a busca com seus resultados em uma transação.
 */
class TripPlanningService
{
    public function __construct(
        private readonly NetworkRepository $networks,
        private readonly RoutePlanner $planner,
        private readonly FloodAlerts $floods,
        private readonly DepartureAdvisor $advisor,
    ) {}

    /**
     * @param  array{origin_id: int, destination_id: int, departure_at?: string|null, modes?: list<string>|null, accessibility_needs?: list<string>|null}  $input
     */
    public function plan(array $input, User $user): TripSearch
    {
        $network = $this->networks->current();

        $modes = $input['modes'] ?? $user->transport_modes ?? [];
        $needs = $input['accessibility_needs'] ?? $user->accessibility_needs ?? [];
        $departureUtc = isset($input['departure_at']) ? CarbonImmutable::parse($input['departure_at'])->utc() : null;

        $options = new PlanningOptions(
            departure: ($departureUtc ?? CarbonImmutable::now())->setTimezone(config('elomob.timezone')),
            allowedModeIds: array_values(array_filter(array_map($network->modeId(...), $modes))),
            needs: array_map(AccessibilityNeed::from(...), $needs),
        );

        $originId = (int) $input['origin_id'];
        $destinationId = (int) $input['destination_id'];

        // Paradas alagadas viram desvio; origem e destino não têm como ser evitados.
        $flooded = $this->floods->activeStops();
        $avoid = array_values(array_diff(array_keys($flooded), [$originId, $destinationId]));
        $safeOptions = $options->with(avoidStopIds: $avoid);

        $routes = [];
        $onRoute = [];
        foreach (RouteCriterion::cases() as $criterion) {
            $route = $this->planner->plan($network, $originId, $destinationId, $criterion, $safeOptions);

            // Sem caminho seco, mostra o trajeto mesmo assim e avisa do alagamento.
            if ($route === null && $avoid !== []) {
                $route = $this->planner->plan($network, $originId, $destinationId, $criterion, $options);

                if ($route !== null) {
                    $onRoute = [...$onRoute, ...array_intersect($network->stopsAlong($route), $avoid)];
                }
            }

            if ($route !== null) {
                $routes[] = $route;
            }
        }

        if ($routes === []) {
            throw new NoRouteFoundException;
        }

        $insights = [
            'flood' => $this->floodInsights($network, $originId, $destinationId, $options, $flooded, $avoid, $onRoute),
            ...$this->advisor->advise($network, $originId, $destinationId, $safeOptions),
        ];

        return DB::transaction(function () use ($input, $user, $modes, $needs, $departureUtc, $routes, $insights) {
            $search = TripSearch::create([
                'user_id' => $user->id,
                'session_hash' => hash('sha256', Str::random(40)),
                'origin_id' => $input['origin_id'],
                'destination_id' => $input['destination_id'],
                'departure_at' => $departureUtc,
                'filters' => ['modes' => array_values($modes), 'accessibility_needs' => array_values($needs)],
                'insights' => $insights,
            ]);

            foreach ($routes as $route) {
                $itinerary = $search->itineraries()->create($route->itineraryAttributes());
                $itinerary->steps()->createMany($route->steps);
            }

            return $search;
        });
    }

    /**
     * Quais paradas alagadas o desvio evitou (estavam no trajeto mais rápido
     * sem desvio), quais o trajeto ainda atravessa e se origem ou destino estão
     * alagados.
     *
     * @param  array<int, int>  $flooded  parada => relatos
     * @param  list<int>  $avoid
     * @param  list<int>  $onRoute
     */
    private function floodInsights(Network $network, int $originId, int $destinationId, PlanningOptions $options, array $flooded, array $avoid, array $onRoute): array
    {
        $avoided = [];

        if ($avoid !== []) {
            $direct = $this->planner->plan($network, $originId, $destinationId, RouteCriterion::Fastest, $options);
            $avoided = $direct === null ? [] : array_intersect($network->stopsAlong($direct), $avoid);
        }

        $onRoute = array_values(array_unique($onRoute));
        $avoided = array_values(array_diff(array_unique($avoided), $onRoute));
        $endpoints = array_values(array_intersect([$originId, $destinationId], array_keys($flooded)));
        $mentioned = array_flip([...$avoided, ...$onRoute, ...$endpoints]);

        return [
            'avoided' => $avoided,
            'on_route' => $onRoute,
            'endpoints' => $endpoints,
            'reports' => array_intersect_key($flooded, $mentioned),
        ];
    }
}
