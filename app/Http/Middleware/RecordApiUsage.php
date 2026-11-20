<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RecordApiUsage
{
    public function handle(Request $request, Closure $next): Response
    {
        $endpoint = $request->route()?->uri();

        try {
            return $next($request);
        } finally {
            if ($endpoint !== null) {
                $this->recordRequest($endpoint, $request->method());
            }
        }
    }

    private function recordRequest(string $endpoint, string $method): void
    {
        try {
            $date = today()->toDateString();
            $now = now();
            $uniqueBy = [
                'date' => $date,
                'endpoint' => $endpoint,
                'method' => $method,
            ];

            DB::table('daily_api_usages')->insertOrIgnore([
                ...$uniqueBy,
                'request_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('daily_api_usages')
                ->where($uniqueBy)
                ->increment('request_count', 1, ['updated_at' => $now]);
        } catch (QueryException $exception) {
            Log::error('No se pudo registrar el uso de API para estadísticas.', [
                'endpoint' => $endpoint,
                'method' => $method,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
