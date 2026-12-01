<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class MobilityIndicators
{
    public function forPeriod(string $start, string $end): array
    {
        $observations = DB::table('mobility_observations')->whereBetween('service_date', [$start, $end]);
        $feedback = DB::table('mobility_feedback')->whereBetween('reported_on', [$start, $end]);

        $byLine = (clone $observations)
            ->join('lines', 'lines.id', '=', 'mobility_observations.line_id')
            ->groupBy('lines.id', 'lines.code', 'lines.name')
            ->select('lines.code', 'lines.name');

        return [
            'demand' => (clone $byLine)
                ->selectRaw('SUM(boardings) AS total, COUNT(*) AS samples')
                ->orderByDesc('total')->orderBy('lines.code')->limit(10)->get(),
            'crowding' => (clone $observations)->where('trips_operated', '>', 0)
                ->select('hour')
                ->selectRaw('COUNT(*) AS samples, SUM(CASE WHEN peak_load > vehicle_capacity THEN 1 ELSE 0 END) AS overloaded')
                ->groupBy('hour')->havingRaw('SUM(CASE WHEN peak_load > vehicle_capacity THEN 1 ELSE 0 END) > 0')
                ->orderByDesc('overloaded')->orderBy('hour')->get(),
            'coverage' => (clone $observations)->select('neighborhood')
                ->selectRaw('SUM(trips_operated) AS operated, SUM(trips_target) AS target')
                ->groupBy('neighborhood')->havingRaw('SUM(trips_operated) < SUM(trips_target)')
                ->orderByRaw('1.0 * SUM(trips_operated) / SUM(trips_target)')->orderBy('neighborhood')->limit(15)->get(),
            'fleet' => (clone $byLine)
                ->selectRaw('SUM(CASE WHEN peak_load > vehicle_capacity THEN 1 ELSE 0 END) AS overloaded')
                ->selectRaw('SUM(CASE WHEN trips_target > trips_operated THEN trips_target - trips_operated ELSE 0 END) AS missing')
                ->havingRaw('SUM(CASE WHEN peak_load > vehicle_capacity OR trips_target > trips_operated THEN 1 ELSE 0 END) > 0')
                ->orderByDesc('overloaded')->orderByDesc('missing')->orderBy('lines.code')->limit(10)->get(),
            'complaints' => (clone $feedback)->where('kind', 'complaint')->select('category')
                ->selectRaw('COUNT(*) AS total')->groupBy('category')->orderByDesc('total')->orderBy('category')->get(),
            'floods' => (clone $feedback)->where('kind', 'flood')
                ->join('stops', 'stops.id', '=', 'mobility_feedback.stop_id')
                ->select('stops.name', 'stops.address')
                ->selectRaw('COUNT(*) AS total, MAX(reported_on) AS last_report')
                ->groupBy('stops.id', 'stops.name', 'stops.address')
                ->orderByDesc('total')->orderByDesc('last_report')->orderBy('stops.name')->limit(10)->get(),
            'satisfaction' => (clone $feedback)->where('kind', 'rating')
                ->selectRaw('COUNT(*) AS responses, AVG(rating) AS average, SUM(CASE WHEN rating >= 4 THEN 1 ELSE 0 END) AS positive')
                ->first(),
        ];
    }
}
