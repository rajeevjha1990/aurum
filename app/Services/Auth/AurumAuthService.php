<?php

namespace App\Services\Auth;

use App\Models\AurumUser;
use App\Models\AurumLoginAttempt;
use App\Models\AurumUserDevice;
use App\Domain\Users\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class AurumAuthService
{
    /**
     * Attempt login with email and password
     */
    public function attemptLogin(string $email, string $password, Request $request): array
    {
        $user = AurumUser::where('email', $email)->first();
     
        // Log the attempt
        $this->logLoginAttempt($email, $request, false);
        
        if (!$user) {
            return ['success' => false, 'reason' => 'invalid_credentials', 'user' => null];
        }
        
        if ($user->isLocked()) {
            return ['success' => false, 'reason' => 'account_locked', 'user' => $user];
        }
        
        if (!$user->isActive() && $user->status !== 'pending') {
            return ['success' => false, 'reason' => 'account_' . $user->status, 'user' => $user];
        }
        
        if (!Hash::check($password, $user->password)) {
            $user->recordFailedLogin();
            return ['success' => false, 'reason' => 'invalid_credentials', 'user' => $user];
        }
        
        // Update successful login attempt
        AurumLoginAttempt::where('email', $email)
            ->where('ip_address', $request->ip())
            ->latest('attempted_at')
            ->first()?->update(['successful' => true]);
        
        // Check if 2FA required
        if ($user->is_2fa_enabled) {
            return ['success' => false, 'reason' => 'requires_2fa', 'user' => $user];
        }
        
        // Login user
        $this->completeLogin($user, $request);
        
        return ['success' => true, 'reason' => 'success', 'user' => $user];
    }

    /**
     * Complete login after 2FA verification
     */
    public function completeLogin(AurumUser $user, Request $request): void
    {
        Auth::guard('aurum')->login($user, true);
        
        $user->recordLogin($request->ip());
        
        // Track device
        $this->trackDevice($user, $request);
    }

    /**
     * Register new user
     */
    public function register(array $data): AurumUser
    {
        return AurumUser::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => $data['role'] ?? UserRole::USER->value,
            'status' => 'pending',
            'country' => $data['country'] ?? 'IN',
            'timezone' => $data['timezone'] ?? 'Asia/Kolkata',
            'language' => $data['language'] ?? 'en',
            'referred_by' => $data['referred_by'] ?? null,
        ]);
    }

    /**
     * Log login attempt
     */
    public function logLoginAttempt(string $email, Request $request, bool $successful, ?string $failureReason = null): void
    {
        AurumLoginAttempt::create([
            'email' => $email,
            'ip_address' => $request->ip(),
            'user_agent' => substr($request->userAgent() ?? '', 0, 500),
            'successful' => $successful,
            'failure_reason' => $failureReason,
            'attempted_at' => now(),
        ]);
    }

    /**
     * Track user device
     */
    public function trackDevice(AurumUser $user, Request $request): AurumUserDevice
    {
        $deviceId = $this->getDeviceId($request);
        
        return AurumUserDevice::updateOrCreate(
            [
                'aurum_user_id' => $user->id,
                'device_id' => $deviceId,
            ],
            [
                'device_name' => $this->getDeviceName($request),
                'device_type' => $this->getDeviceType($request),
                'browser' => $this->getBrowser($request),
                'platform' => $this->getPlatform($request),
                'ip_address' => $request->ip(),
                'last_active_at' => now(),
            ]
        );
    }

    /**
     * Generate unique device ID from request
     */
    private function getDeviceId(Request $request): string
    {
        $ua = $request->userAgent() ?? 'unknown';
        $ip = $request->ip();
        return substr(hash('sha256', $ua . $ip), 0, 64);
    }

    private function getDeviceName(Request $request): string
    {
        return substr($request->userAgent() ?? 'Unknown', 0, 100);
    }

    private function getDeviceType(Request $request): string
    {
        $ua = strtolower($request->userAgent() ?? '');
        if (str_contains($ua, 'mobile')) return 'mobile';
        if (str_contains($ua, 'tablet')) return 'tablet';
        return 'desktop';
    }

    private function getBrowser(Request $request): string
    {
        $ua = $request->userAgent() ?? '';
        if (str_contains($ua, 'Chrome')) return 'Chrome';
        if (str_contains($ua, 'Firefox')) return 'Firefox';
        if (str_contains($ua, 'Safari')) return 'Safari';
        if (str_contains($ua, 'Edge')) return 'Edge';
        return 'Unknown';
    }

    private function getPlatform(Request $request): string
    {
        $ua = $request->userAgent() ?? '';
        if (str_contains($ua, 'Windows')) return 'Windows';
        if (str_contains($ua, 'Mac')) return 'macOS';
        if (str_contains($ua, 'Linux')) return 'Linux';
        if (str_contains($ua, 'Android')) return 'Android';
        if (str_contains($ua, 'iOS') || str_contains($ua, 'iPhone')) return 'iOS';
        return 'Unknown';
    }

    /**
     * Logout user
     */
    public function logout(Request $request): void
    {
        Auth::guard('aurum')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
