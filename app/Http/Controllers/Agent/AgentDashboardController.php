<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgentDashboardController extends Controller
{
    private function agentId(): int
    {
        return \Auth::guard('aurum')->id() ?? 0;
    }
    
    /**
     * Agent main dashboard
     */
    public function index()
    {
        $agentId = $this->agentId();
        $agent = DB::table('aurum_users')->find($agentId);
        
        // Referred users
        $referredUsers = DB::table('aurum_users')
            ->where('referred_by', $agentId)
            ->select('id', 'name', 'email', 'phone', 'is_kyc_verified', 'created_at', 'last_login_at', 'status')
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Stats
        $totalReferred = $referredUsers->count();
        $kycVerified = $referredUsers->where('is_kyc_verified', 1)->count();
        $activeUsers = $referredUsers->filter(function($u) {
            return $u->last_login_at && \Carbon\Carbon::parse($u->last_login_at)->diffInDays(now()) <= 30;
        })->count();
        $newThisMonth = $referredUsers->filter(function($u) {
            return \Carbon\Carbon::parse($u->created_at)->month === now()->month;
        })->count();
        
        // Trading volume from referred users
        $referredIds = $referredUsers->pluck('id')->toArray();
        $tradingVolume = 0;
        $totalTrades = 0;
        $totalFees = 0;
        
        if (count($referredIds) > 0) {
            $tradingVolume = DB::table('aurum_virtual_trades')
                ->whereIn('aurum_user_id', $referredIds)
                ->sum('margin_locked_usc');
            $totalTrades = DB::table('aurum_virtual_trades')
                ->whereIn('aurum_user_id', $referredIds)
                ->count();
            $totalFees = DB::table('aurum_virtual_trades')
                ->whereIn('aurum_user_id', $referredIds)
                ->sum('fee_usc');
        }
        
        // Real commission data
        $commissionService = new \App\Services\CommissionService();
        $commissionSummary = $commissionService->getAgentSummary($agentId);
        $commissionHistory = $commissionService->getAgentHistory($agentId, 20);
        
        // Referral link
        $referralLink = url('/app/register?ref=' . $agent->referral_code);
        
        // Recent referred user activity
        $recentActivity = [];
        if (count($referredIds) > 0) {
            $recentActivity = DB::table('aurum_virtual_trades')
                ->leftJoin('aurum_users', 'aurum_virtual_trades.aurum_user_id', '=', 'aurum_users.id')
                ->select(
                    'aurum_virtual_trades.*',
                    'aurum_users.name as user_name'
                )
                ->whereIn('aurum_virtual_trades.aurum_user_id', $referredIds)
                ->orderBy('aurum_virtual_trades.id', 'desc')
                ->limit(10)
                ->get();
        }
        
        return view('app.agent.dashboard', compact(
            'agent', 'referredUsers', 'totalReferred', 'kycVerified', 'activeUsers',
            'newThisMonth', 'tradingVolume', 'totalTrades', 'totalFees',
            'commissionSummary', 'commissionHistory', 'referralLink', 'recentActivity'
        ));
    }
    
    /**
     * Referred users detailed view
     */
    public function referredUsers()
    {
        $agentId = $this->agentId();
        
        $users = DB::table('aurum_users')
            ->where('referred_by', $agentId)
            ->leftJoin('aurum_wallets', 'aurum_users.id', '=', 'aurum_wallets.aurum_user_id')
            ->select(
                'aurum_users.*',
                'aurum_wallets.balance_usc'
            )
            ->orderBy('aurum_users.created_at', 'desc')
            ->get();
        
        // Add trade stats per user
        foreach ($users as $u) {
            $u->total_trades = DB::table('aurum_virtual_trades')
                ->where('aurum_user_id', $u->id)
                ->count();
            $u->open_trades = DB::table('aurum_virtual_trades')
                ->where('aurum_user_id', $u->id)
                ->where('status', 'open')
                ->count();
        }
        
        return view('app.agent.referred-users', compact('users'));
    }

    /**
     * Commission detail page
     */
    public function commissions()
    {
        $agentId = $this->agentId();
        $service = new \App\Services\CommissionService();
        
        $summary = $service->getAgentSummary($agentId);
        $history = $service->getAgentHistory($agentId, 100);
        
        $payouts = \DB::table("aurum_agent_payouts")
            ->where("agent_user_id", $agentId)
            ->orderBy("id", "desc")
            ->get();
        
        return view("app.agent.commissions", compact("summary", "history", "payouts"));
    }
    
    /**
     * Request payout
     */
    public function requestPayout(\Illuminate\Http\Request $request)
    {
        $validated = $request->validate([
            "payout_method" => "required|in:wallet_credit,bank_transfer",
            "bank_account_id" => "nullable|integer",
        ]);
        
        $service = new \App\Services\CommissionService();
        $result = $service->requestPayout(
            $this->agentId(),
            $validated["payout_method"],
            $validated["bank_account_id"] ?? null
        );
        
        if (isset($result["error"])) {
            return back()->withErrors(["error" => $result["error"]]);
        }
        
        return back()->with("success", "Payout request created · " . $result["reference"] . " · " . number_format($result["amount_usc"]) . " USC · Awaiting admin approval");
    }
}