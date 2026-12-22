<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffPermission
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $user = $request->user();
        if (!$user || !$user->is_staff || !$user->is_active) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Staff authentication required.'], 403);
            }
            return redirect()->route('admin.login');
        }

        if ($permission && !$user->hasPermission($permission)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => "Permission '{$permission}' denied for role '{$user->primaryRoleSlug()}'."], 403);
            }
            abort(403, "Access denied. Role '{$user->primaryRoleSlug()}' lacks permission '{$permission}'.");
        }

        return $next($request);
    }
}
