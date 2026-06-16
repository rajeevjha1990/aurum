<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class SuspiciousActivityService
{
    /**
     * Detect new IP login
     */
    public function detectNewIPLogin(int $userId, string $ipAddress, string $userAgent): ?int
    {
        $profile = $this->getOrCreateProfile($userId);
        $knownIps = json_decode($profile->known_ips ?? '[]', true) ?: [];
        
        if (in_array($ipAddress, $knownIps)) return null; // Known IP
        
        // First-ever login → just add to known IPs, no alert
        if (count($knownIps) === 0) {
            $this->addKnownIP($userId, $ipAddress);
            return null;
        }
        
        // New IP - create alert
        $activityId = $this->logActivity([
            'user_id' => $userId,
            'type' => 'new_ip_login',
            'severity' => 'medium',
            'risk_score' => 30,
            'title' => 'Login from new IP address',
            'description' => "User logged in from new IP: $ipAddress",
            'detection_data' => [
                'new_ip' => $ipAddress,
                'known_ips_count' => count($knownIps),
                'user_agent' => substr($userAgent, 0, 200),
            ],
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
        
        $this->addKnownIP($userId, $ipAddress);
        $this->updateRiskScore($userId, 10);
        
        // Notify user
        NotificationService::notify($userId, 'security', 'New Login Detected', 
            "Login from IP: $ipAddress · If this wasn't you, contact support.",
            ['severity' => 'warning', 'icon' => '🔒']
        );
        
        return $activityId;
    }
    
    /**
     * Detect failed login burst
     */
    public function detectFailedLoginBurst(string $email, string $ipAddress): ?int
    {
        // Count failed logins in last 5 minutes
        $count = DB::table('aurum_audit_logs')
            ->where('action', 'auth.login_failed')
            ->where('description', 'like', "%$email%")
            ->where('created_at', '>=', now()->subMinutes(5))
            ->count();
        
        if ($count < 5) return null;
        
        $user = DB::table('aurum_users')->where('email', $email)->first();
        $userId = $user ? $user->id : null;
        
        return $this->logActivity([
            'user_id' => $userId,
            'type' => 'failed_login_burst',
            'severity' => 'high',
            'risk_score' => 70,
            'title' => 'Multiple failed login attempts',
            'description' => "$count failed login attempts in 5 minutes for $email",
            'detection_data' => [
                'failed_attempts' => $count,
                'email' => $email,
                'ip_address' => $ipAddress,
            ],
            'ip_address' => $ipAddress,
        ]);
    }
    
    /**
     * Detect large wallet change
     */
    public function detectLargeWalletChange(int $userId, int $amountUsc, string $reason): ?int
    {
        $threshold = 1000000; // 1 lakh USC = $10,000
        
        if (abs($amountUsc) < $threshold) return null;
        
        $activityId = $this->logActivity([
            'user_id' => $userId,
            'type' => 'large_wallet_change',
            'severity' => 'high',
            'risk_score' => 60,
            'title' => 'Large wallet balance change',
            'description' => "Wallet changed by " . number_format($amountUsc) . " USC · $reason",
            'detection_data' => [
                'amount_usc' => $amountUsc,
                'reason' => $reason,
                'threshold_usc' => $threshold,
            ],
        ]);
        
        $this->updateRiskScore($userId, 15);
        return $activityId;
    }
    
    /**
     * Detect rapid trades
     */
    public function detectRapidTrades(int $userId): ?int
    {
        $count = DB::table('aurum_user_trade_orders')
            ->where('aurum_user_id', $userId)
            ->where('created_at', '>=', now()->subMinute())
            ->count();
        
        if ($count < 5) return null;
        
        return $this->logActivity([
            'user_id' => $userId,
            'type' => 'rapid_trades',
            'severity' => 'medium',
            'risk_score' => 40,
            'title' => 'Rapid trade submissions',
            'description' => "$count trade orders in 1 minute",
            'detection_data' => ['trades_count' => $count],
        ]);
    }
    
    /**
     * Detect trade volume spike
     */
    public function detectTradeVolumeSpike(int $userId, int $volumeUsc): ?int
    {
        // Get user's average volume last 30 days
        $avgVolume = DB::table('aurum_virtual_trades')
            ->where('aurum_user_id', $userId)
            ->where('created_at', '>=', now()->subDays(30))
            ->avg('margin_locked_usc');
        
        if (!$avgVolume || $avgVolume < 1000) return null; // Not enough data
        
        // Trade is 10x normal?
        if ($volumeUsc < ($avgVolume * 10)) return null;
        
        return $this->logActivity([
            'user_id' => $userId,
            'type' => 'trade_volume_spike',
            'severity' => 'medium',
            'risk_score' => 50,
            'title' => 'Trade volume spike detected',
            'description' => "Trade volume " . number_format($volumeUsc) . " USC is " . round($volumeUsc / $avgVolume) . "x user's average",
            'detection_data' => [
                'volume_usc' => $volumeUsc,
                'avg_volume_usc' => round($avgVolume),
                'spike_multiplier' => round($volumeUsc / $avgVolume, 1),
            ],
        ]);
    }
    
    /**
     * Detect unusual time login (3-5 AM local time)
     */
    public function detectUnusualTimeLogin(int $userId): ?int
    {
        $hour = (int)now()->setTimezone('Asia/Kolkata')->format('H');
        
        if ($hour < 3 || $hour > 5) return null;
        
        return $this->logActivity([
            'user_id' => $userId,
            'type' => 'unusual_time_login',
            'severity' => 'low',
            'risk_score' => 20,
            'title' => 'Login during unusual hours',
            'description' => "User logged in at $hour AM IST",
            'detection_data' => ['hour_ist' => $hour],
        ]);
    }
    
    /**
     * Core: Log a detected activity
     */
    private function logActivity(array $data): int
    {
        $reference = 'SUS' . strtoupper(Str::random(10));
        
        $activityId = DB::table('aurum_suspicious_activity')->insertGetId([
            'reference' => $reference,
            'aurum_user_id' => $data['user_id'],
            'activity_type' => $data['type'],
            'severity' => $data['severity'],
            'risk_score' => $data['risk_score'],
            'title' => $data['title'],
            'description' => $data['description'],
            'detection_data' => json_encode($data['detection_data']),
            'threshold_data' => isset($data['threshold_data']) ? json_encode($data['threshold_data']) : null,
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
            'status' => 'detected',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        // Update user profile incident count
        if ($data['user_id']) {
            DB::table('aurum_user_risk_profile')
                ->where('aurum_user_id', $data['user_id'])
                ->update([
                    'total_incidents' => DB::raw('total_incidents + 1'),
                    'last_incident_at' => now(),
                    'updated_at' => now(),
                ]);
            
            // Auto-pause if critical
            if ($data['severity'] === 'critical') {
                DB::table('aurum_user_risk_profile')
                    ->where('aurum_user_id', $data['user_id'])
                    ->update(['is_paused' => true]);
                
                DB::table('aurum_suspicious_activity')
                    ->where('id', $activityId)
                    ->update(['status' => 'auto_paused']);
            }
        }
        
        return $activityId;
    }
    
    /**
     * Get or create user risk profile
     */
    private function getOrCreateProfile(int $userId)
    {
        $profile = DB::table('aurum_user_risk_profile')->where('aurum_user_id', $userId)->first();
        
        if (!$profile) {
            DB::table('aurum_user_risk_profile')->insert([
                'aurum_user_id' => $userId,
                'current_risk_score' => 0,
                'risk_level' => 'low',
                'known_ips' => json_encode([]),
                'known_devices' => json_encode([]),
                'last_assessed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $profile = DB::table('aurum_user_risk_profile')->where('aurum_user_id', $userId)->first();
        }
        
        return $profile;
    }
    
    /**
     * Add known IP for user
     */
    private function addKnownIP(int $userId, string $ip): void
    {
        $profile = $this->getOrCreateProfile($userId);
        $knownIps = json_decode($profile->known_ips ?? '[]', true) ?: [];
        
        if (!in_array($ip, $knownIps)) {
            $knownIps[] = $ip;
            // Keep last 10
            if (count($knownIps) > 10) $knownIps = array_slice($knownIps, -10);
            
            DB::table('aurum_user_risk_profile')
                ->where('aurum_user_id', $userId)
                ->update([
                    'known_ips' => json_encode($knownIps),
                    'updated_at' => now(),
                ]);
        }
    }
    
    /**
     * Update user's risk score
     */
    private function updateRiskScore(int $userId, int $increment): void
    {
        $profile = $this->getOrCreateProfile($userId);
        $newScore = min(100, $profile->current_risk_score + $increment);
        
        $riskLevel = 'low';
        if ($newScore >= 80) $riskLevel = 'critical';
        elseif ($newScore >= 60) $riskLevel = 'high';
        elseif ($newScore >= 30) $riskLevel = 'medium';
        
        DB::table('aurum_user_risk_profile')
            ->where('aurum_user_id', $userId)
            ->update([
                'current_risk_score' => $newScore,
                'risk_level' => $riskLevel,
                'last_assessed_at' => now(),
                'updated_at' => now(),
            ]);
    }
    
    /**
     * Mark activity as reviewed
     */
    public function reviewActivity(int $activityId, int $reviewerId, string $status, string $notes = ''): bool
    {
        $activity = DB::table('aurum_suspicious_activity')->find($activityId);
        if (!$activity) return false;
        
        DB::table('aurum_suspicious_activity')->where('id', $activityId)->update([
            'status' => $status,
            'reviewed_by' => $reviewerId,
            'reviewed_at' => now(),
            'admin_notes' => $notes,
            'updated_at' => now(),
        ]);
        
        // Update profile
        if ($activity->aurum_user_id) {
            if ($status === 'false_positive') {
                DB::table('aurum_user_risk_profile')
                    ->where('aurum_user_id', $activity->aurum_user_id)
                    ->update(['false_positives' => DB::raw('false_positives + 1'), 'updated_at' => now()]);
            } elseif ($status === 'confirmed') {
                DB::table('aurum_user_risk_profile')
                    ->where('aurum_user_id', $activity->aurum_user_id)
                    ->update(['confirmed_incidents' => DB::raw('confirmed_incidents + 1'), 'updated_at' => now()]);
            }
        }
        
        return true;
    }
    
    /**
     * Get stats
     */
    public function getStats(): array
    {
        return [
            'total_24h' => DB::table('aurum_suspicious_activity')->where('created_at', '>=', now()->subDay())->count(),
            'detected' => DB::table('aurum_suspicious_activity')->where('status', 'detected')->count(),
            'critical' => DB::table('aurum_suspicious_activity')->where('severity', 'critical')->where('status', 'detected')->count(),
            'high' => DB::table('aurum_suspicious_activity')->where('severity', 'high')->where('status', 'detected')->count(),
            'auto_paused_users' => DB::table('aurum_user_risk_profile')->where('is_paused', 1)->count(),
            'high_risk_users' => DB::table('aurum_user_risk_profile')->whereIn('risk_level', ['high', 'critical'])->count(),
        ];
    }
}
