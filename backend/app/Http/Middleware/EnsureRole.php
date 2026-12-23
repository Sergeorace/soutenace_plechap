<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Usage : ->middleware('role:administrateur,gestionnaire')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Non authentifié.'], 401);
        }

        foreach ($roles as $role) {
            if ($user->hasRole(trim($role))) {
                return $next($request);
            }
        }

        // Journalise les accès refusés (supervision — pas de données sensibles).
        Log::warning('security.access_denied', [
            'utilisateur_id' => $user->id,
            'route' => $request->path(),
            'method' => $request->method(),
            'ip' => $request->ip(),
            'roles_requis' => $roles,
        ]);

        return response()->json(['message' => 'Droits insuffisants.'], 403);
    }
}
