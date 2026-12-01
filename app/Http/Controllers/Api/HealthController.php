<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Planning\NetworkRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Confirma que a API alcança o PostgreSQL com PostGIS e que a rede está carregada.
 */
class HealthController extends Controller
{
    public function __invoke(NetworkRepository $networks): JsonResponse
    {
        try {
            DB::scalar('SELECT postgis_lib_version()');
            $networks->currentVersion();

            return response()->json(['status' => 'ok'], headers: ['Cache-Control' => 'no-store']);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['status' => 'error'], 503, ['Cache-Control' => 'no-store']);
        }
    }
}
