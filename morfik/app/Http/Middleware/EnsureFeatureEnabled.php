<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Kapalı modülün adresleri 404 verir: ->middleware('feature:certificates') */
class EnsureFeatureEnabled
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless(feature($feature), 404);

        return $next($request);
    }
}
