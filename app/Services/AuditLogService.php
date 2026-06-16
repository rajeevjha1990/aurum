<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Request;

class AuditLogService
{
    /**
     * Log an audit event
     */
    public static function log(string $action, array $data = []): int
    {
        $actor = self::getCurrentActor();
        
        $logId = DB::table('aurum_audit_logs')->insertGetId([
            'reference' => 'AUD' . strtoupper(Str::random(10)),
            'actor_user_id' => $actor['user_id'],
            'actor_role' => $actor['role'],
            'actor_name' => $actor['name'],
            'actor_email' => $actor['email'],
            'action' => $action,
            'action_category' => $data['category'] ?? self::guessCategory($action),
            'target_type' => $data['target_type'] ?? null,
            'target_id' => $data['target_id'] ?? null,
            'target_name' => $data['target_name'] ?? null,
            'old_values' => isset($data['old_values']) ? json_encode($data['old_values']) : null,
            'new_values' => isset($data['new_values']) ? json_encode($data['new_values']) : null,
            'description' => $data['description'] ?? null,
            'ip_address' => Request::ip() ?? null,
            'user_agent' => substr(Request::userAgent() ?? '', 0, 500),
            'http_method' => Request::method() ?? null,
            'http_url' => substr(Request::fullUrl() ?? '', 0, 500),
            'severity' => $data['severity'] ?? 'info',
            'metadata' => isset($data['metadata']) ? json_encode($data['metadata']) : null,
            'created_at' => now(),
        ]);
        
        return $logId;
    }
    
    /**
     * Get current authenticated user info
     */
    private static function getCurrentActor(): array
    {
        $user = \Auth::guard('aurum')->user();
        
        if (!$user) {
            return [
                'user_id' => null,
                'role' => 'guest',
                'name' => null,
                'email' => null,
            ];
        }
        
        return [
            'user_id' => $user->id,
            'role' => $user->role ?? 'user',
            'name' => $user->name,
            'email' => $user->email,
        ];
    }
    
    /**
     * Guess category from action
     */
    private static function guessCategory(string $action): string
    {
        if (str_starts_with($action, 'kyc.')) return 'kyc';
        if (str_starts_with($action, 'wallet.')) return 'wallet';
        if (str_starts_with($action, 'trade.')) return 'trade';
        if (str_starts_with($action, 'p2p.')) return 'p2p';
        if (str_starts_with($action, 'user.')) return 'user';
        if (str_starts_with($action, 'pool.')) return 'pool';
        if (str_starts_with($action, 'tds.')) return 'tds';
        if (str_starts_with($action, 'settings.')) return 'settings';
        if (str_starts_with($action, 'auth.')) return 'auth';
        return 'general';
    }
    
    /**
     * Get logs with filters
     */
    public static function getLogs(array $filters = [], int $limit = 100): array
    {
        $query = DB::table('aurum_audit_logs')
            ->orderBy('id', 'desc');
        
        if (!empty($filters['actor_user_id'])) {
            $query->where('actor_user_id', $filters['actor_user_id']);
        }
        if (!empty($filters['action_category'])) {
            $query->where('action_category', $filters['action_category']);
        }
        if (!empty($filters['severity'])) {
            $query->where('severity', $filters['severity']);
        }
        if (!empty($filters['target_type'])) {
            $query->where('target_type', $filters['target_type']);
        }
        if (!empty($filters['target_id'])) {
            $query->where('target_id', $filters['target_id']);
        }
        if (!empty($filters['from_date'])) {
            $query->where('created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->where('created_at', '<=', $filters['to_date']);
        }
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                  ->orWhere('actor_name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%");
            });
        }
        
        return $query->limit($limit)->get()->toArray();
    }
    
    /**
     * Get stats
     */
    public static function getStats(): array
    {
        return [
            'total_logs' => DB::table('aurum_audit_logs')->count(),
            'today_logs' => DB::table('aurum_audit_logs')->whereDate('created_at', today())->count(),
            'critical_today' => DB::table('aurum_audit_logs')
                ->where('severity', 'critical')
                ->whereDate('created_at', today())->count(),
            'unique_actors_today' => DB::table('aurum_audit_logs')
                ->whereDate('created_at', today())
                ->distinct('actor_user_id')
                ->count('actor_user_id'),
            'by_category' => DB::table('aurum_audit_logs')
                ->select('action_category', DB::raw('count(*) as count'))
                ->whereDate('created_at', today())
                ->groupBy('action_category')
                ->get(),
        ];
    }
}
