<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\Exceptions\UnauthorizedException;

/**
 * Role Middleware — Check Native users.role Column Only
 * 
 * Middleware untuk validasi role berdasarkan kolom native users.role
 * Mendukung multiple roles dengan pipe separator (|)
 * 
 * Usage:
 *   - ->middleware('role:super_admin')
 *   - ->middleware('role:super_admin|marbot')
 */
class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $roles  Pipe-separated role names (e.g., 'super_admin|marbot')
     * @return mixed
     */
    public function handle(Request $request, Closure $next, $roles)
    {
        // Get authenticated user
        $user = auth()->user();

        // Guest user
        if (!$user) {
            throw UnauthorizedException::notLoggedIn();
        }

        // Parse allowed roles from middleware parameter
        $allowedRoles = array_filter(explode('|', $roles));

        // Check if user's native role matches any allowed role
        if (in_array($user->role ?? null, $allowedRoles, true)) {
            return $next($request);
        }

        // User role doesn't match requirements
        throw UnauthorizedException::forRoles($allowedRoles);
    }
}
