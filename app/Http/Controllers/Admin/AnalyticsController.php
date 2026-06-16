<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Analytics\AdvancedAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index(Request $request, AdvancedAnalyticsService $service)
    {
        $userId = $request->get('user_id');
        $userId = $userId === 'all' ? null : (int)$userId;
        $days = (int)$request->get('days', 90);
        
        $heatmap = $service->getTimeHeatmap($userId);
        $risk = $service->getRiskMetrics($userId, $days);
        $drawdown = $service->getDrawdownAnalysis($userId, $days);
        
        // Users with trades for filter
        $users = DB::table('aurum_users')
            ->whereIn('id', DB::table('aurum_virtual_trades')->distinct()->pluck('aurum_user_id'))
            ->select('id', 'name')
            ->get();
        
        return view('app.admin.analytics.index', compact('heatmap', 'risk', 'drawdown', 'users', 'userId', 'days'));
    }
}
