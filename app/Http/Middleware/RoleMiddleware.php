<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Non authentifié.'], 401);
            }
            return redirect()->route('login')->with('warning', 'Veuillez vous connecter pour accéder à cette page.');
        }

        $user = Auth::user();

        // Check if account has been deactivated
        if (!$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Compte désactivé.'], 403);
            }

            return redirect()->route('login')->with('error', 'Votre compte a été suspendu par un administrateur. Contactez le support.');
        }

        // Check if user role matches one of required roles
        if (!empty($roles) && !in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Accès refusé : permissions insuffisantes.'], 403);
            }

            abort(403, "Accès refusé : vous n'avez pas les autorisations nécessaires pour accéder à cette section.");
        }

        return $next($request);
    }
}
