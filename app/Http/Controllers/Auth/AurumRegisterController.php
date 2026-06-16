<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\AurumAuthService;
use App\Models\AurumUser;
use App\Domain\Users\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AurumRegisterController extends Controller
{
    public function __construct(
        private AurumAuthService $authService
    ) {}

    /**
     * Show registration form
     */
    public function showRegisterForm(Request $request)
    {
        if (Auth::guard('aurum')->check()) {
            return redirect(Auth::guard('aurum')->user()->getDashboardRoute());
        }
        
        // Check for referral code
        $referralCode = $request->query('ref');
        $referredBy = null;
        if ($referralCode) {
            $referrer = AurumUser::where('referral_code', $referralCode)->first();
            if ($referrer) {
                $referredBy = $referrer->id;
                session(['referral_code' => $referralCode]);
            }
        }
        
        return view('app.auth.register', [
            'referralCode' => $referralCode,
        ]);
    }

    /**
     * Process registration
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|min:2|max:100',
            'email' => 'required|email|unique:aurum_users,email',
            'phone' => 'nullable|string|max:20|unique:aurum_users,phone',
            'password' => 'required|string|min:8|confirmed',
            'role' => ['nullable', Rule::in(['user', 'agent'])], // admin/employee only via admin panel
            'terms' => 'accepted',
        ]);

        // Handle referral
        $referredBy = null;
        if ($referralCode = session('referral_code')) {
            $referrer = AurumUser::where('referral_code', $referralCode)->first();
            if ($referrer) {
                $referredBy = $referrer->id;
            }
        }

        $user = $this->authService->register([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => $validated['role'] ?? 'user',
            'referred_by' => $referredBy,
        ]);

        // Auto-login after registration
        Auth::guard('aurum')->login($user, true);
        $user->update(['status' => 'active']);
        $user->recordLogin($request->ip());
        
        // Clear referral session
        session()->forget('referral_code');

        return redirect($user->getDashboardRoute())
            ->with('success', 'Welcome to Aurum Trade! Your account has been created.');
    }
}
