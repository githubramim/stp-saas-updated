<?php

namespace App\Http\Controllers;

use App\Services\Ops\HealthCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Machine-readable readiness endpoint. Returns 200 when the app can serve
 * traffic and 503 when a hard dependency (database/cache/storage) is down.
 * A degraded scheduler/queue backlog still returns 200 so uptime monitors do
 * not page for a temporarily missing heartbeat.
 */
class HealthController extends Controller
{
    public function __invoke(Request $request, HealthCheckService $health): JsonResponse
    {
        $token = (string) config('ops.health.token', '');

        if ($token !== '') {
            $provided = (string) ($request->header('X-Health-Token') ?: $request->query('token', ''));

            abort_unless(hash_equals($token, $provided), 403);
        }

        $result = $health->check();

        return response()->json($result, $result['status'] === 'fail' ? 503 : 200);
    }
}
