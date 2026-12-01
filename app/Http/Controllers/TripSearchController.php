<?php

namespace App\Http\Controllers;

use App\Exceptions\NoRouteFoundException;
use App\Models\Itinerary;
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

    public function search(Request $request, TripPlanningService $planner): Response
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
            $result = $planner->plan($input, $request->user());
        } catch (NoRouteFoundException) {
            throw ValidationException::withMessages(['trip' => 'Nenhuma rota encontrada. Confira as paradas, o horário e suas preferências.']);
        }

        $search = $result['search']->load(['origin', 'destination', 'itineraries']);

        if ($result['guest_token'] !== null) {
            $tokens = $request->session()->get('trip_search_tokens', []);
            $tokens[$search->id] = $result['guest_token'];
            $request->session()->put('trip_search_tokens', array_slice($tokens, -20, preserve_keys: true));
        }

        return response()->view('resultados', ['search' => $search], headers: self::PRIVATE_HEADERS);
    }

    public function show(Request $request, Itinerary $itinerary): Response
    {
        $search = $itinerary->tripSearch;
        $tokens = $request->session()->get('trip_search_tokens', []);
        $token = $tokens[$search->id] ?? null;
        $allowed = $search->user_id !== null
            ? $request->user()?->id === $search->user_id
            : is_string($token) && hash_equals($search->session_hash, $search::hashToken($token));
        abort_unless($allowed, 404);

        $itinerary->load([
            'tripSearch.origin', 'tripSearch.destination', 'steps.connection.fromStop',
            'steps.connection.toStop', 'steps.connection.transportMode', 'steps.connection.line',
        ]);

        return response()->view('detalhes-viagem', compact('itinerary'), headers: self::PRIVATE_HEADERS);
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
