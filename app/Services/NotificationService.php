<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class NotificationService
{
    /**
     * Create notification for user
     */
    public static function notify(
        int $userId,
        string $category,
        string $title,
        string $message,
        array $options = []
    ): int {
        return DB::table('aurum_notifications')->insertGetId([
            'aurum_user_id' => $userId,
            'category' => $category,
            'severity' => $options['severity'] ?? 'info',
            'icon' => $options['icon'] ?? self::categoryIcon($category),
            'title' => $title,
            'message' => $message,
            'action_url' => $options['action_url'] ?? null,
            'action_label' => $options['action_label'] ?? null,
            'metadata' => isset($options['metadata']) ? json_encode($options['metadata']) : null,
            'is_read' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
    
    /**
     * Broadcast to all users (or by role)
     */
    public static function broadcast(string $category, string $title, string $message, array $options = []): int
    {
        $query = DB::table('aurum_users')->whereNull('deleted_at');
        
        if (isset($options['role'])) {
            $query->where('role', $options['role']);
        }
        
        $userIds = $query->pluck('id');
        $count = 0;
        
        foreach ($userIds as $uid) {
            self::notify($uid, $category, $title, $message, $options);
            $count++;
        }
        
        return $count;
    }
    
    /**
     * Get user's notifications
     */
    public static function getUserNotifications(int $userId, bool $unreadOnly = false, int $limit = 50): array
    {
        $query = DB::table('aurum_notifications')
            ->where('aurum_user_id', $userId)
            ->orderBy('id', 'desc');
        
        if ($unreadOnly) $query->where('is_read', false);
        
        return $query->limit($limit)->get()->toArray();
    }
    
    /**
     * Unread count
     */
    public static function getUnreadCount(int $userId): int
    {
        return DB::table('aurum_notifications')
            ->where('aurum_user_id', $userId)
            ->where('is_read', false)
            ->count();
    }
    
    /**
     * Mark single notification as read
     */
    public static function markRead(int $notificationId, int $userId): bool
    {
        return DB::table('aurum_notifications')
            ->where('id', $notificationId)
            ->where('aurum_user_id', $userId)
            ->update([
                'is_read' => true,
                'read_at' => now(),
                'updated_at' => now(),
            ]) > 0;
    }
    
    /**
     * Mark all as read for user
     */
    public static function markAllRead(int $userId): int
    {
        return DB::table('aurum_notifications')
            ->where('aurum_user_id', $userId)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
                'updated_at' => now(),
            ]);
    }
    
    /**
     * Delete old notifications (cleanup)
     */
    public static function cleanup(int $daysOld = 30): int
    {
        return DB::table('aurum_notifications')
            ->where('created_at', '<', now()->subDays($daysOld))
            ->where('is_read', true)
            ->delete();
    }
    
    private static function categoryIcon(string $category): string
    {
        return match($category) {
            'trade' => '📈',
            'kyc' => '📝',
            'wallet' => '💰',
            'p2p' => '🔁',
            'system' => '⚙️',
            'security' => '🔒',
            'commission' => '💵',
            'support' => '🎫',
            'announcement' => '📢',
            default => '🔔',
        };
    }
}
