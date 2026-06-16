<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\AurumAuthService;
use App\Services\Auth\TwoFactorService;
use App\Models\AurumUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AurumLoginController extends Controller
{
    public function __construct(
        private AurumAuthService $authService,
        private TwoFactorService $twoFactorService
    ) {}

    /**
     * Show login form
     */
    public function showLoginForm()
    {
        if (Auth::guard('aurum')->check()) {
            return redirect(Auth::guard('aurum')->user()->getDashboardRoute());
        }
        return view('app.auth.login');
    }

    /**
     * Process login
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:8',
        ]);

        $result = $this->authService->attemptLogin(
            $request->email,
            $request->password,
            $request
        );

        if (!$result['success']) {
            return match($result['reason']) {
                'requires_2fa' => $this->redirectTo2FA($result['user']),
                'account_locked' => back()->withErrors([
                    'email' => 'Account locked. Try again later.'
                ])->withInput($request->only('email')),
                'account_suspended' => back()->withErrors([
                    'email' => 'Account suspended. Contact support.'
                ])->withInput($request->only('email')),
                'account_banned' => back()->withErrors([
                    'email' => 'Account banned.'
                ])->withInput($request->only('email')),
                default => back()->withErrors([
                    'email' => 'Invalid credentials.'
                ])->withInput($request->only('email')),
            };
        }

        return redirect($result['user']->getDashboardRoute());
    }

    /**
     * Show 2FA challenge form
     */
    private function redirectTo2FA(AurumUser $user)
    {
        session(['2fa:user:id' => $user->id]);
        return redirect()->route('app.2fa.challenge');
    }

    /**
     * Show 2FA challenge form
     */
    public function show2FAChallenge()
    {
        if (!session()->has('2fa:user:id')) {
            return redirect()->route('app.login');
        }
        return view('app.auth.2fa-challenge');
    }

    /**
     * Verify 2FA code
     */
    public function verify2FA(Request $request)
    {
        $request->validate([
            'code' => 'required|string|min:6|max:10',
        ]);

        $userId = session('2fa:user:id');
        if (!$userId) {
            return redirect()->route('app.login');
        }

        $user = AurumUser::find($userId);
        if (!$user) {
            session()->forget('2fa:user:id');
            return redirect()->route('app.login');
        }

        $code = str_replace([' ', '-'], '', $request->code);
        $secret = $this->twoFactorService->getSecret($user);
        
        // Try TOTP first
        $valid = $secret && $this->twoFactorService->verifyCode($secret, $code);
        
        // Try backup code if TOTP failed
        if (!$valid) {
            $valid = $this->twoFactorService->verifyBackupCode($user, $request->code);
        }

        if (!$valid) {
            return back()->withErrors(['code' => 'Invalid 2FA code.']);
        }

        session()->forget('2fa:user:id');
        $this->authService->completeLogin($user, $request);

        return redirect($user->getDashboardRoute());
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        $this->authService->logout($request);
        return redirect()->route('app.login');
    }
}
