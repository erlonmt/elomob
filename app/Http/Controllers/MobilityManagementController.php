<?php

namespace App\Http\Controllers;

use App\Models\Line;
use App\Services\MobilityIndicators;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MobilityManagementController extends Controller
{
    public function index(Request $request, MobilityIndicators $indicators): View
    {
        $filter = $request->validate(['days' => ['nullable', 'integer', Rule::in([7, 30, 90])]]);
        $days = (int) ($filter['days'] ?? 30);
        $end = now(config('elomob.timezone'));
        $start = $end->copy()->subDays($days - 1);

        return view('mobility.management', [
            ...$indicators->forPeriod($start->toDateString(), $end->toDateString()),
            'days' => $days,
            'start' => $start,
            'end' => $end,
            'lines' => Line::orderBy('code')->get(['id', 'code', 'name']),
            'categories' => config('mobility.complaints'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $localTime = now(config('elomob.timezone'));
        $data = $request->validate([
            'line_id' => ['required', 'integer', 'exists:lines,id'],
            'neighborhood' => ['required', 'string', 'max:100'],
            'service_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$localTime->toDateString()],
            'hour' => ['required', 'integer', 'between:0,23'],
            'boardings' => ['required', 'integer', 'between:0,100000'],
            'peak_load' => ['required', 'integer', 'between:0,10000'],
            'vehicle_capacity' => ['required', 'integer', 'between:1,10000'],
            'trips_operated' => ['required', 'integer', 'between:0,1000'],
            'trips_target' => ['required', 'integer', 'between:1,1000'],
        ]);

        if ($data['service_date'] === $localTime->toDateString() && (int) $data['hour'] >= $localTime->hour) {
            throw ValidationException::withMessages(['hour' => 'Informe uma faixa horária já encerrada no horário do Recife.']);
        }
        if ((int) $data['trips_operated'] === 0 && ((int) $data['boardings'] > 0 || (int) $data['peak_load'] > 0)) {
            throw ValidationException::withMessages(['boardings' => 'Informe zero embarques e zero passageiros a bordo quando nenhuma viagem foi realizada.']);
        }

        $data['neighborhood'] = Str::lower(Str::squish($data['neighborhood']));
        $timestamp = now();
        DB::table('mobility_observations')->upsert([
            [...$data, 'created_at' => $timestamp, 'updated_at' => $timestamp],
        ], ['line_id', 'neighborhood', 'service_date', 'hour'], [
            'boardings', 'peak_load', 'vehicle_capacity', 'trips_operated', 'trips_target', 'updated_at',
        ]);

        return back()->with('status', 'Registro operacional salvo.');
    }
}
