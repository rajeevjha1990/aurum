<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAurumAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::guard('aurum')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            return redirect()->route('app.login');
        }

        $user = Auth::guard('aurum')->user();

        if ($user->isLocked()) {
            Auth::guard('aurum')->logout();
            return redirect()->route('app.login')
                ->withErrors(['email' => 'Account locked.']);
        }

        if (!$user->isActive() && $user->status !== 'pending') {
            Auth::guard('aurum')->logout();
            return redirect()->route('app.login')
                ->withErrors(['email' => 'Account ' . $user->status . '.']);
        }

        return $next($request);
    }
}
