<?php

namespace App\Http\Controllers;

use App\Exceptions\NoRouteFoundException;
use App\Models\Itinerary;
use App\Services\BoardingOptions;
use App\Services\CrowdingForecast;
use App\Support\ItineraryTimeline;
use App\Services\Planning\TripPlanningService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class TripSearchController extends Controller
{
    private const PRIVATE_HEADERS = [
        'Cache-Control' => 'private, no-store',
        'Referrer-Policy' => 'no-referrer',
    ];

    public function create(): Response
    {
        return response()->view('resultados', headers: self::PRIVATE_HEADERS);
    }

    public function search(Request $request, TripPlanningService $planner, CrowdingForecast $forecast): Response
    {
        $input = $request->validate([
            'origin_id' => ['required', 'integer', 'exists:stops,id'],
            'destination_id' => ['required', 'integer', 'different:origin_id', 'exists:stops,id'],
            'departure_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ], [
            'origin_id.required' => 'Selecione uma parada de origem.',
            'destination_id.required' => 'Selecione uma parada de destino.',
            'destination_id.different' => 'Escolha uma parada de destino diferente da origem.',
            'departure_at.date_format' => 'Informe um horário de saída válido.',
        ], [
            'origin_id' => 'parada de origem',
            'destination_id' => 'parada de destino',
            'departure_at' => 'horário de saída',
        ]);

        if (isset($input['departure_at'])) {
            $input['departure_at'] = CarbonImmutable::createFromFormat(
                '!Y-m-d\TH:i', $input['departure_at'], config('elomob.timezone'),
            )->toIso8601String();
        }

        try {
            $search = $planner->plan($input, $request->user());
        } catch (NoRouteFoundException) {
            throw ValidationException::withMessages(['trip' => 'Nenhuma rota encontrada. Confira as paradas, o horário e suas preferências.']);
        }

        $search->load(['origin', 'destination', 'itineraries.steps.connection']);

        $departure = $search->departure_at ?? $search->created_at;
        $crowding = $search->itineraries->mapWithKeys(fn (Itinerary $itinerary) => [
            $itinerary->id => CrowdingForecast::worst($forecast->forItinerary($itinerary, $departure)),
        ]);

        return response()->view('resultados', ['search' => $search, 'crowding' => $crowding], headers: self::PRIVATE_HEADERS);
    }

    public function show(Request $request, Itinerary $itinerary, CrowdingForecast $forecast, BoardingOptions $boardingOptions): Response
    {
        abort_unless($request->user()->id === $itinerary->tripSearch->user_id, 404);

        $itinerary->load([
            'tripSearch.origin', 'tripSearch.destination', 'steps.connection.fromStop',
            'steps.connection.toStop', 'steps.connection.transportMode', 'steps.connection.line',
        ]);

        $departure = $itinerary->tripSearch->departure_at ?? $itinerary->tripSearch->created_at;
        $timeline = ItineraryTimeline::build($itinerary, $departure, $forecast->forItinerary($itinerary, $departure));
        $boarding = $boardingOptions->forTimeline($timeline, $itinerary->tripSearch->destination_id);

        return response()->view('detalhes-viagem', compact('itinerary', 'timeline', 'boarding'), headers: self::PRIVATE_HEADERS);
    }

    public function history(Request $request): View
    {
        $searches = $request->user()->tripSearches()
            ->with(['origin', 'destination', 'itineraries'])
            ->latest('id')
            ->paginate(10);

        return view('historico', compact('searches'));
    }
}
