<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'actor_user_id' => $request->get('actor_user_id'),
            'action_category' => $request->get('category'),
            'severity' => $request->get('severity'),
            'search' => $request->get('search'),
        ];
        
        $logs = AuditLogService::getLogs($filters, 100);
        
        // Hydrate logs with actor info
        $logs = collect($logs)->map(function ($log) {
            $log->old_values = $log->old_values ? json_decode($log->old_values, true) : null;
            $log->new_values = $log->new_values ? json_decode($log->new_values, true) : null;
            $log->metadata = $log->metadata ? json_decode($log->metadata, true) : null;
            return $log;
        });
        
        $stats = AuditLogService::getStats();
        
        // Categories for filter
        $categories = ['kyc', 'wallet', 'trade', 'p2p', 'pool', 'tds', 'settings', 'user', 'auth', 'general'];
        
        // Recent actors
        $recentActors = DB::table('aurum_audit_logs')
            ->select('actor_user_id', 'actor_name')
            ->whereNotNull('actor_user_id')
            ->distinct()
            ->limit(20)
            ->get();
        
        return view('app.admin.audit.index', compact('logs', 'stats', 'categories', 'recentActors', 'filters'));
    }
    
    public function show($id)
    {
        $log = DB::table('aurum_audit_logs')->find($id);
        if (!$log) {
            return redirect()->route('app.admin.audit')->withErrors(['error' => 'Log not found']);
        }
        
        $log->old_values = $log->old_values ? json_decode($log->old_values, true) : null;
        $log->new_values = $log->new_values ? json_decode($log->new_values, true) : null;
        $log->metadata = $log->metadata ? json_decode($log->metadata, true) : null;
        
        return view('app.admin.audit.show', compact('log'));
    }
}
