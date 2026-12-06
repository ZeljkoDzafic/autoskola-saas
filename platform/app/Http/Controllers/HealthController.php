<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

final class HealthController extends Controller
{
    public function check(): JsonResponse
    {
        $db = DB::connection()->getPdo() !== null;

        return response()->json([
            'status' => $db ? 'ok' : 'error',
            'database' => $db ? 'connected' : 'disconnected',
            'service' => 'autoskola-saas',
        ]);
    }
}
