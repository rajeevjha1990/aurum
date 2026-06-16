<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::guard('aurum')->user();

        if (!$user) {
            return redirect()->route('app.login');
        }

        $userRole = $user->role->value;
        
        if (!in_array($userRole, $roles)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Forbidden. Required role: ' . implode(', ', $roles),
                ], 403);
            }
            abort(403, 'Access denied for your role.');
        }

        return $next($request);
    }
}
