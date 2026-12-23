<?php

namespace App\Http\Controllers;

use App\Enums\OpsAction;
use App\Services\Ops\OpsLogger;
use App\Services\Ops\OpsRunner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OpsController extends Controller
{
    public function __invoke(Request $request, string $action, OpsRunner $runner, OpsLogger $logger): JsonResponse
    {
        $opsAction = OpsAction::from($action);

        if ($request->isMethod('GET') && $opsAction !== OpsAction::Health) {
            return response()->json(['ok' => false, 'error' => 'method_not_allowed'], 405);
        }

        $started = hrtime(true);
        $result = $runner->run($opsAction);
        $durationMs = (int) ((hrtime(true) - $started) / 1_000_000);

        $logger->log($request, $action, $result['ok'] ? 'success' : 'failed', $result['output'], $durationMs);

        return response()->json([
            'ok' => $result['ok'],
            'action' => $action,
            'duration_ms' => $durationMs,
            'output' => $result['output'],
            'data' => $result['data'] ?? null,
        ], $result['ok'] ? 200 : 500);
    }
}
