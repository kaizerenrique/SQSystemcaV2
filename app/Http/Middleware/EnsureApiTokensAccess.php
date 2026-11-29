<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiTokensAccess
{
    /**
     * Restrict API token management to administrator accounts.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();

        if ($route && str_starts_with((string) $route->getName(), 'api-tokens.')) {
            abort_unless($this->isAdministrator($request->user()), 403);
        }

        return $next($request);
    }

    private function isAdministrator($user): bool
    {
        try {
            return (bool) $user?->hasRole('Administrador');
        } catch (\Throwable $e) {
            return false;
        }
    }
}
