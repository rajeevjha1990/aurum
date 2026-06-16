<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    private function userId(): int
    {
        return \Auth::guard('aurum')->id() ?? 0;
    }
    
    /**
     * Main notifications page
     */
    public function index(Request $request)
    {
        $unreadOnly = $request->boolean('unread', false);
        $notifications = NotificationService::getUserNotifications($this->userId(), $unreadOnly, 100);
        $unreadCount = NotificationService::getUnreadCount($this->userId());
        
        return view('app.user.notifications.index', compact('notifications', 'unreadCount', 'unreadOnly'));
    }
    
    /**
     * AJAX: Get latest 10 notifications + unread count
     */
    public function fetch()
    {
        return response()->json([
            'unread_count' => NotificationService::getUnreadCount($this->userId()),
            'recent' => NotificationService::getUserNotifications($this->userId(), false, 10),
        ]);
    }
    
    /**
     * Mark single as read
     */
    public function markRead($id)
    {
        NotificationService::markRead((int)$id, $this->userId());
        return back();
    }
    
    /**
     * Mark all as read
     */
    public function markAllRead()
    {
        $count = NotificationService::markAllRead($this->userId());
        return back()->with('success', "$count notifications marked as read");
    }
}
