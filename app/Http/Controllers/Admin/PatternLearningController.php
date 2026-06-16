<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Learning\PatternLearningService;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatternLearningController extends Controller
{
    public function index(PatternLearningService $service)
    {
        $performance = $service->getPatternPerformance();
        
        $patterns = DB::table('aurum_trade_patterns')
            ->orderBy('priority', 'desc')
            ->orderBy('id', 'asc')
            ->get();
        
        // Recent user trade contexts (last 50)
        $recentContexts = DB::table('aurum_user_trade_contexts')
            ->leftJoin('aurum_virtual_trades', 'aurum_user_trade_contexts.virtual_trade_id', '=', 'aurum_virtual_trades.id')
            ->leftJoin('aurum_users', 'aurum_user_trade_contexts.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_user_trade_contexts.*',
                'aurum_virtual_trades.reference as trade_ref',
                'aurum_virtual_trades.trade_type',
                'aurum_virtual_trades.lot_size',
                'aurum_users.name as user_name'
            )
            ->orderBy('aurum_user_trade_contexts.id', 'desc')
            ->limit(50)
            ->get();
        
        $stats = [
            'total_patterns' => DB::table('aurum_trade_patterns')->count(),
            'active_patterns' => DB::table('aurum_trade_patterns')->where('is_active', 1)->count(),
            'patterns_with_data' => DB::table('aurum_pattern_performance')->count(),
            'total_contexts' => DB::table('aurum_user_trade_contexts')->count(),
            'wins_captured' => DB::table('aurum_user_trade_contexts')->where('trade_outcome', 'win')->count(),
            'losses_captured' => DB::table('aurum_user_trade_contexts')->where('trade_outcome', 'loss')->count(),
        ];
        
        return view('app.admin.learning.index', compact('performance', 'patterns', 'recentContexts', 'stats'));
    }
    
    /**
     * Update pattern weight or active status
     */
    public function updatePattern(Request $request, $id)
    {
        $validated = $request->validate([
            'weight' => 'required|numeric|min:0|max:2',
            'is_active' => 'nullable|boolean',
        ]);
        
        $pattern = DB::table('aurum_trade_patterns')->find($id);
        if (!$pattern) return back()->withErrors(['error' => 'Pattern not found']);
        
        DB::table('aurum_trade_patterns')->where('id', $id)->update([
            'weight' => $validated['weight'],
            'is_active' => !empty($validated['is_active']),
            'updated_at' => now(),
        ]);
        
        AuditLogService::log('pattern.updated', [
            'category' => 'trade',
            'target_type' => 'trade_pattern',
            'target_id' => $id,
            'target_name' => $pattern->pattern_name,
            'old_values' => ['weight' => $pattern->weight, 'is_active' => $pattern->is_active],
            'new_values' => ['weight' => $validated['weight'], 'is_active' => !empty($validated['is_active'])],
            'severity' => 'warning',
        ]);
        
        return back()->with('success', 'Pattern updated');
    }
    
    /**
     * View context detail
     */
    public function contextDetail($id)
    {
        $context = DB::table('aurum_user_trade_contexts')
            ->leftJoin('aurum_virtual_trades', 'aurum_user_trade_contexts.virtual_trade_id', '=', 'aurum_virtual_trades.id')
            ->leftJoin('aurum_users', 'aurum_user_trade_contexts.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_user_trade_contexts.*',
                'aurum_virtual_trades.reference as trade_ref',
                'aurum_virtual_trades.trade_type',
                'aurum_virtual_trades.lot_size',
                'aurum_virtual_trades.entry_price',
                'aurum_virtual_trades.exit_price',
                'aurum_users.name as user_name'
            )
            ->where('aurum_user_trade_contexts.id', $id)
            ->first();
        
        if (!$context) return back()->withErrors(['error' => 'Context not found']);
        
        $context->indicator_snapshot = json_decode($context->indicator_snapshot, true);
        $context->market_context = json_decode($context->market_context, true);
        $context->detected_patterns = json_decode($context->detected_patterns, true) ?? [];
        
        return view('app.admin.learning.context', compact('context'));
    }
}
