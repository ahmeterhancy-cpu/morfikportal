<?php

namespace App\Services\Ops;

use App\Models\OpsLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Her ops çağrısını storage/logs/ops.log'a ve (tablo varsa) ops_logs'a yazar.
 */
class OpsLogger
{
    public function log(Request $request, string $action, string $status, ?string $output = null, ?int $durationMs = null): void
    {
        $output = $output === null ? null : Str::limit($output, 60000);

        Log::channel('ops')->info("[{$status}] {$action}", [
            'ip' => $request->ip(),
            'duration_ms' => $durationMs,
            'output' => $output === null ? null : Str::limit($output, 2000),
        ]);

        try {
            OpsLog::create([
                'action' => Str::limit($action, 50, ''),
                'status' => $status,
                'ip' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
                'output' => $output,
                'duration_ms' => $durationMs,
            ]);
        } catch (Throwable) {
            // İlk migrate öncesi ops_logs tablosu yoktur; dosya kaydı yeterli.
        }
    }
}
