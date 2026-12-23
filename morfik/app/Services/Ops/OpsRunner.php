<?php

namespace App\Services\Ops;

use App\Enums\OpsAction;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Ops eylemlerini süreç içinde (Artisan::call) çalıştırır; proc_open/exec gerekmez.
 */
class OpsRunner
{
    /**
     * @return array{ok: bool, output: string, data?: array<string, mixed>}
     */
    public function run(OpsAction $action): array
    {
        if ($action === OpsAction::Health) {
            return ['ok' => true, 'output' => 'ok', 'data' => $this->health()];
        }

        [$command, $parameters] = $action->command();

        // migrate/seed paylaşımlı hostingte 30 sn varsayılanını aşabilir
        @set_time_limit(300);

        try {
            $exitCode = Artisan::call($command, $parameters);

            return ['ok' => $exitCode === 0, 'output' => trim(Artisan::output())];
        } catch (Throwable $e) {
            report($e);

            return ['ok' => false, 'output' => $e::class.': '.$e->getMessage()];
        }
    }

    private function oldestJobMinutes(): ?int
    {
        try {
            $created = DB::table('jobs')->min('created_at');

            return $created ? (int) floor((time() - (int) $created) / 60) : 0;
        } catch (Throwable) {
            return null;
        }
    }

    /** @return array<string, mixed> */
    public function health(): array
    {
        $database = 'ok';
        $pendingJobs = null;
        $failedJobs = null;

        try {
            DB::connection()->getPdo();
            $pendingJobs = DB::table('jobs')->count();
            $failedJobs = DB::table('failed_jobs')->count();
        } catch (Throwable $e) {
            $database = 'error: '.class_basename($e);
        }

        $lastCron = null;
        try {
            $lastCron = \Illuminate\Support\Facades\Cache::get('scheduler.last_run');
        } catch (Throwable) {
            //
        }

        return [
            'last_cron' => $lastCron,
            'cron_ok' => $lastCron !== null && now()->diffInMinutes(\Illuminate\Support\Carbon::parse($lastCron), true) <= 5,
            'oldest_pending_job_minutes' => $this->oldestJobMinutes(),
            'app' => config('app.name'),
            'env' => app()->environment(),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'timezone' => config('app.timezone'),
            'time' => now()->toIso8601String(),
            'database' => $database,
            'pending_jobs' => $pendingJobs,
            'failed_jobs' => $failedJobs,
            'maintenance' => app()->isDownForMaintenance(),
            'config_cached' => app()->configurationIsCached(),
            'storage_writable' => is_writable(storage_path('framework')),
            'uploads_writable' => is_writable(public_path('uploads')),
        ];
    }
}
