<?php

namespace App\Http\Middleware;

use App\Services\Ops\OpsLogger;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * /_ops/* koruması: token tanımlı değilse 404; token + izinli IP zorunlu;
 * yanlış denemeler IP başına sınırlanır.
 *
 * Rate limit `file` önbelleğinde tutulur: ilk `migrate` öncesinde
 * veritabanı önbellek tablosu henüz yoktur.
 */
class VerifyOpsAccess
{
    public function __construct(private OpsLogger $logger) {}

    public function handle(Request $request, Closure $next): Response
    {
        $config = config('morfik.ops');
        $token = (string) ($config['token'] ?? '');

        if ($token === '') {
            abort(404);
        }

        $limiter = new RateLimiter(Cache::store('file'));
        $key = 'ops-fail:'.$request->ip();
        $action = (string) $request->route('action');

        if ($limiter->tooManyAttempts($key, (int) $config['max_attempts'])) {
            $this->logger->log($request, $action, 'throttled', 'Çok fazla hatalı deneme.');

            return response()->json(['ok' => false, 'error' => 'too_many_attempts'], 429, [
                'Retry-After' => $limiter->availableIn($key),
            ]);
        }

        $tokenOk = hash_equals($token, (string) $request->header('X-Ops-Token', ''));
        $ipOk = in_array($request->ip(), $config['allowed_ips'] ?? [], true);

        if (! $tokenOk || ! $ipOk) {
            $limiter->hit($key, (int) $config['decay_seconds']);
            $this->logger->log($request, $action, 'denied', $tokenOk ? 'IP izinli değil.' : 'Geçersiz token.');

            return response()->json(['ok' => false, 'error' => 'forbidden'], 403);
        }

        $limiter->clear($key);

        return $next($request);
    }
}
