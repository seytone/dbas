<?php

namespace App\Http\Middleware;

use App\Services\RenewalDigestService;
use Closure;

/**
 * Respaldo del cron: si el hosting no ejecuta tareas programadas, el resumen
 * se genera con la primera visita del período. Nunca interrumpe la petición.
 */
class EnsureRenewalDigest
{
	public function handle($request, Closure $next)
	{
		if ($request->isMethod('get') && ! $request->expectsJson()) {
			try {
				app(RenewalDigestService::class)->generateIfDue();
			} catch (\Throwable $e) {
				report($e);
			}
		}

		return $next($request);
	}
}
