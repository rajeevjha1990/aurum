<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SystemMonitorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SystemMonitorController extends Controller
{
    public function index(SystemMonitorService $service)
    {
        $stats = $service->getLiveStats();
        $alerts = $service->getActiveAlerts();
        
        // Check thresholds in real-time
        $service->checkThresholds();
        
        // Historical metrics (last 24 hours)
        $history = $service->getHistoricalMetrics(24);
        
        // Recent API errors
        $recentErrors = DB::table('aurum_api_logs')
            ->where('status_code', '>=', 500)
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();
        
        // Top slow endpoints
        $slowEndpoints = DB::table('aurum_api_logs')
            ->where('created_at', '>=', now()->subHour())
            ->select('endpoint', 'method', DB::raw('AVG(response_time_ms) as avg_ms'), DB::raw('COUNT(*) as count'))
            ->groupBy('endpoint', 'method')
            ->orderBy('avg_ms', 'desc')
            ->limit(10)
            ->get();
        
        return view('app.admin.monitor.index', compact('stats', 'alerts', 'history', 'recentErrors', 'slowEndpoints'));
    }
    
    public function liveStats(SystemMonitorService $service)
    {
        return response()->json($service->getLiveStats());
    }
    
    public function snapshot(SystemMonitorService $service)
    {
        $id = $service->captureSnapshot();
        return back()->with('success', 'Snapshot captured · ID ' . $id);
    }
    
    public function resolveAlert($id, SystemMonitorService $service)
    {
        $service->resolveAlert((int)$id);
        return back()->with('success', 'Alert resolved');
    }
}
