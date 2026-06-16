<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = Auth::guard('aurum')->user();

        if (!$user) {
            return redirect()->route('app.login');
        }

        if (!$user->hasPermission($permission)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Permission denied: ' . $permission,
                ], 403);
            }
            abort(403, "You don't have permission: {$permission}");
        }

        return $next($request);
    }
}
