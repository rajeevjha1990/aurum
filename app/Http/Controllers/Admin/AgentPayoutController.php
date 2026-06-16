<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CommissionService;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgentPayoutController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', 'all');
        
        $query = DB::table('aurum_agent_payouts')
            ->leftJoin('aurum_users', 'aurum_agent_payouts.agent_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_agent_payouts.*',
                'aurum_users.name as agent_name',
                'aurum_users.email as agent_email'
            )
            ->orderBy('aurum_agent_payouts.id', 'desc');
        
        if ($status !== 'all') {
            $query->where('aurum_agent_payouts.status', $status);
        }
        
        $payouts = $query->limit(100)->get();
        
        $stats = [
            'pending_count' => DB::table('aurum_agent_payouts')->where('status', 'pending')->count(),
            'pending_amount_usc' => DB::table('aurum_agent_payouts')->where('status', 'pending')->sum('payout_amount_usc'),
            'paid_today_usc' => DB::table('aurum_agent_payouts')->where('status', 'paid')->whereDate('paid_at', today())->sum('payout_amount_usc'),
            'total_paid_usc' => DB::table('aurum_agent_payouts')->where('status', 'paid')->sum('payout_amount_usc'),
        ];
        
        return view('app.admin.payouts.index', compact('payouts', 'stats', 'status'));
    }
    
    public function show($id)
    {
        $payout = DB::table('aurum_agent_payouts')
            ->leftJoin('aurum_users', 'aurum_agent_payouts.agent_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_agent_payouts.*',
                'aurum_users.name as agent_name',
                'aurum_users.email as agent_email',
                'aurum_users.phone as agent_phone'
            )
            ->where('aurum_agent_payouts.id', $id)
            ->first();
        
        if (!$payout) return redirect()->route('app.admin.payouts')->withErrors(['error' => 'Payout not found']);
        
        // Linked commissions
        $commissions = DB::table('aurum_commission_ledger')
            ->leftJoin('aurum_users', 'aurum_commission_ledger.referred_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_commission_ledger.*',
                'aurum_users.name as referred_name'
            )
            ->where('payout_id', $id)
            ->orderBy('aurum_commission_ledger.id', 'desc')
            ->get();
        
        // Bank account (if used)
        $bank = null;
        if ($payout->bank_account_id) {
            $bank = DB::table('aurum_user_bank_accounts')->find($payout->bank_account_id);
        }
        
        return view('app.admin.payouts.show', compact('payout', 'commissions', 'bank'));
    }
    
    public function approve(Request $request, $id, CommissionService $service)
    {
        $adminId = \Auth::guard('aurum')->id() ?? 1;
        
        $result = $service->approvePayout((int)$id, $adminId);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', 'Payout approved · Agent wallet credited');
    }
    
    public function reject(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);
        
        $payout = DB::table('aurum_agent_payouts')->find($id);
        if (!$payout) return back()->withErrors(['error' => 'Not found']);
        if ($payout->status !== 'pending') return back()->withErrors(['error' => 'Already processed']);
        
        DB::beginTransaction();
        try {
            // Revert linked commissions back to 'credited' status
            DB::table('aurum_commission_ledger')
                ->where('payout_id', $id)
                ->update([
                    'payout_id' => null,
                    'updated_at' => now(),
                ]);
            
            DB::table('aurum_agent_payouts')->where('id', $id)->update([
                'status' => 'rejected',
                'admin_notes' => $validated['reason'],
                'processed_by' => \Auth::guard('aurum')->id() ?? 1,
                'updated_at' => now(),
            ]);
            
            AuditLogService::log('payout.rejected', [
                'category' => 'wallet',
                'target_type' => 'agent_payout',
                'target_id' => $id,
                'description' => 'Payout rejected: ' . $validated['reason'],
                'severity' => 'warning',
            ]);
            
            DB::commit();
            return back()->with('success', 'Payout rejected · Commissions reverted to available');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
