<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AutoTradeViewController extends Controller
{
    private function userId(): int
    {
        return \Auth::guard('aurum')->id() ?? 1;
    }
    
    public function index()
    {
        $userId = $this->userId();
        
        $settings = DB::table('aurum_user_trade_settings')->where('aurum_user_id', $userId)->first();
        
        if (!$settings) {
            DB::table('aurum_user_trade_settings')->insert([
                'aurum_user_id' => $userId,
                'auto_trade_enabled' => 0,
                'auto_trade_lot_size' => 0.01,
                'min_signal_confidence' => 70,
                'max_daily_loss_usc' => 100000,
                'max_single_trade_usc' => 50000,
                'max_trades_per_day' => 10,
                'margin_call_threshold_usc' => 50000,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $settings = DB::table('aurum_user_trade_settings')->where('aurum_user_id', $userId)->first();
        }
        
        $autoOrders = DB::table('aurum_user_trade_orders')
            ->where('aurum_user_id', $userId)
            ->where('source_type', 'auto_signal')
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get();
        
        $stats = [
            'enabled' => $settings && $settings->auto_trade_enabled,
            'total_auto_trades' => DB::table('aurum_user_trade_orders')->where('aurum_user_id', $userId)->where('source_type', 'auto_signal')->count(),
            'executed' => DB::table('aurum_user_trade_orders')->where('aurum_user_id', $userId)->where('source_type', 'auto_signal')->where('status', 'executed')->count(),
            'rejected' => DB::table('aurum_user_trade_orders')->where('aurum_user_id', $userId)->where('source_type', 'auto_signal')->where('approval_status', 'rejected')->count(),
            'pending' => DB::table('aurum_user_trade_orders')->where('aurum_user_id', $userId)->where('source_type', 'auto_signal')->where('approval_status', 'pending')->count(),
        ];
        
        $autoTradePnl = DB::table('aurum_virtual_trades')->where('aurum_user_id', $userId)->where('source_type', 'auto_signal')->where('status', '!=', 'open')->sum('net_pnl_usc');
        
        return view('app.user.auto-trade.index', compact('settings', 'autoOrders', 'stats', 'autoTradePnl'));
    }
    
    /**
     * Toggle auto-trade on/off
     */
    public function toggle(Request $request)
    {
        $userId = $this->userId();
        $enabled = $request->boolean('enabled');
        
        DB::table('aurum_user_trade_settings')
            ->where('aurum_user_id', $userId)
            ->update([
                'auto_trade_enabled' => $enabled ? 1 : 0,
                'auto_trade_started_at' => $enabled ? now() : null,
                'updated_at' => now(),
            ]);
        
        AuditLogService::log('auto_trade.toggled', [
            'category' => 'trade',
            'description' => 'Auto-trade ' . ($enabled ? 'enabled' : 'disabled'),
            'severity' => 'info',
        ]);
        
        return back()->with('success', 'Auto-trade ' . ($enabled ? 'enabled' : 'disabled'));
    }
    
    /**
     * Update auto-trade settings
     */
    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'auto_trade_lot_size' => 'required|numeric|min:0.01|max:1.00',
            'min_signal_confidence' => 'required|integer|min:50|max:100',
            'max_daily_loss_usc' => 'required|integer|min:10000',
            'max_single_trade_usc' => 'required|integer|min:1000',
            'max_trades_per_day' => 'required|integer|min:1|max:100',
        ]);
        
        $userId = $this->userId();
        
        DB::table('aurum_user_trade_settings')
            ->where('aurum_user_id', $userId)
            ->update(array_merge($validated, ['updated_at' => now()]));
        
        return back()->with('success', 'Settings updated');
    }
}
