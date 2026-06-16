<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SuspiciousActivityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SuspiciousActivityController extends Controller
{
    public function index(Request $request, SuspiciousActivityService $service)
    {
        $severity = $request->get('severity');
        $status = $request->get('status', 'detected');
        $type = $request->get('type');
        
        $query = DB::table('aurum_suspicious_activity')
            ->leftJoin('aurum_users', 'aurum_suspicious_activity.aurum_user_id', '=', 'aurum_users.id')
            ->select('aurum_suspicious_activity.*', 'aurum_users.name as user_name', 'aurum_users.email as user_email')
            ->orderBy('aurum_suspicious_activity.id', 'desc');
        
        if ($severity) $query->where('severity', $severity);
        if ($status) $query->where('aurum_suspicious_activity.status', $status);
        if ($type) $query->where('activity_type', $type);
        
        $activities = $query->limit(100)->get();
        
        $stats = $service->getStats();
        
        // High risk users
        $highRiskUsers = DB::table('aurum_user_risk_profile')
            ->join('aurum_users', 'aurum_user_risk_profile.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_users.id', 'aurum_users.name', 'aurum_users.email',
                'aurum_user_risk_profile.current_risk_score', 
                'aurum_user_risk_profile.risk_level',
                'aurum_user_risk_profile.total_incidents',
                'aurum_user_risk_profile.is_paused'
            )
            ->whereIn('risk_level', ['medium', 'high', 'critical'])
            ->orderBy('current_risk_score', 'desc')
            ->limit(20)
            ->get();
        
        return view('app.admin.security.index', compact('activities', 'stats', 'highRiskUsers', 'severity', 'status', 'type'));
    }
    
    public function review(Request $request, $id, SuspiciousActivityService $service)
    {
        $validated = $request->validate([
            'status' => 'required|in:reviewed,false_positive,confirmed',
            'notes' => 'nullable|string|max:500',
        ]);
        
        $reviewerId = \Auth::guard('aurum')->id() ?? 1;
        $service->reviewActivity((int)$id, $reviewerId, $validated['status'], $validated['notes'] ?? '');
        
        return back()->with('success', 'Activity marked as ' . str_replace('_', ' ', $validated['status']));
    }
    
    public function unpauseUser($userId)
    {
        DB::table('aurum_user_risk_profile')
            ->where('aurum_user_id', $userId)
            ->update(['is_paused' => false, 'updated_at' => now()]);
        
        return back()->with('success', 'User unpaused');
    }
}
