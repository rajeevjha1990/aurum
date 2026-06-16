<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BalanceController extends Controller
{
    private function userId(): int
    {
        return \Auth::guard('aurum')->id() ?? 1;
    }
    
    public function index(Request $request)
    {
        $userId = $this->userId();
        $type = $request->get('type');
        $direction = $request->get('direction');
        $period = $request->get('period', 'all');
        
        // Wallet
        $wallet = DB::table('aurum_wallets')->where('aurum_user_id', $userId)->first();
        if (!$wallet) {
            DB::table('aurum_wallets')->insert([
                'aurum_user_id' => $userId,
                'balance_usc' => 0,
                'locked_usc' => 0,
                'total_deposited_usc' => 0,
                'total_withdrawn_usc' => 0,
                'total_pnl_usc' => 0,
                'total_fees_paid_usc' => 0,
                'hwm_balance_usc' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $wallet = DB::table('aurum_wallets')->where('aurum_user_id', $userId)->first();
        }
        
        // Transactions
        $query = DB::table('aurum_transactions')
            ->where('aurum_user_id', $userId)
            ->orderBy('id', 'desc');
        
        if ($type) $query->where('type', $type);
        if ($direction) $query->where('direction', $direction);
        if ($period === 'today') $query->whereDate('created_at', today());
        if ($period === 'week') $query->where('created_at', '>=', now()->subDays(7));
        if ($period === 'month') $query->where('created_at', '>=', now()->subDays(30));
        
        $transactions = $query->limit(200)->get();
        
        // Aggregate per-type stats
        $typeStats = DB::table('aurum_transactions')
            ->where('aurum_user_id', $userId)
            ->select('type', 'direction', DB::raw('SUM(amount_usc) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('type', 'direction')
            ->get();
        
        // Floating P&L · open trades
        $floatingPnl = DB::table('aurum_virtual_trades')
            ->where('aurum_user_id', $userId)
            ->where('status', 'open')
            ->sum('floating_pnl_usc');
        
        return view('app.user.balance.index', compact('wallet', 'transactions', 'typeStats', 'floatingPnl', 'type', 'direction', 'period'));
    }
}
