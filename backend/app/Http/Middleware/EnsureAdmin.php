<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Réserve une route aux comptes administrateurs (à placer après auth:sanctum). */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->estAdmin()) {
            return response()->json(['message' => 'Accès réservé à l\'équipe Locavia.'], 403);
        }

        return $next($request);
    }
}
