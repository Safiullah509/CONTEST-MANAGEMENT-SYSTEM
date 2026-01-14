<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle($request, Closure $next, ...$roles)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $allowedRoles = $this->normalizeRoles($roles);

        if (!in_array($user->role, $allowedRoles, true)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return $next($request);
    }

    protected function normalizeRoles(array $roles): array
    {
        return array_map(function ($role) {
            return match ($role) {
                'admin', User::ROLE_ADMIN => User::ROLE_ADMIN,
                'vip', User::ROLE_VIP => User::ROLE_VIP,
                'signed-in', User::ROLE_SIGNED_IN => User::ROLE_SIGNED_IN,
                'guest', User::ROLE_GUEST => User::ROLE_GUEST,
                default => $role,
            };
        }, $roles);
    }
}
