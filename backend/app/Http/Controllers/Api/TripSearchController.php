<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PlanTripRequest;
use App\Http\Resources\TripSearchResource;
use App\Models\TripSearch;
use App\Services\Planning\TripPlanningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TripSearchController extends Controller
{
    /** Histórico de buscas da conta autenticada. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $searches = $request->user()->tripSearches()
            ->with(['origin', 'destination'])
            ->latest()
            ->paginate(15);

        return TripSearchResource::collection($searches);
    }

    public function store(PlanTripRequest $request, TripPlanningService $planning): JsonResponse
    {
        $search = $planning->plan($request->validated(), $request->user());

        $resource = new TripSearchResource($this->loadResults($search));

        return $resource->response()
            ->header('Cache-Control', 'private, no-store')
            ->setStatusCode(201);
    }

    public function show(Request $request, TripSearch $tripSearch): TripSearchResource
    {
        abort_unless($request->user()->id === $tripSearch->user_id, 404);

        return new TripSearchResource($this->loadResults($tripSearch));
    }

    private function loadResults(TripSearch $search): TripSearch
    {
        return $search->load([
            'origin.transportMode',
            'destination.transportMode',
            'itineraries' => fn ($q) => $q->orderBy('id'),
            'itineraries.steps.connection' => fn ($q) => $q->withGeoJson(),
            'itineraries.steps.connection.transportMode',
            'itineraries.steps.connection.line',
            'itineraries.steps.connection.fromStop',
            'itineraries.steps.connection.toStop',
        ]);
    }
}
