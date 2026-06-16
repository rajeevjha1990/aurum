<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Trading\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WalletController extends Controller
{
    /**
     * Admin: List all wallets
     */
    public function index()
    {
        $wallets = DB::table('aurum_wallets')
            ->leftJoin('aurum_users', 'aurum_wallets.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_wallets.*',
                'aurum_users.name as user_name',
                'aurum_users.email as user_email',
                'aurum_users.role as user_role'
            )
            ->orderBy('aurum_wallets.balance_usc', 'desc')
            ->get();
        
        $stats = [
            'total_wallets' => DB::table('aurum_wallets')->count(),
            'total_balance' => DB::table('aurum_wallets')->sum('balance_usc'),
            'total_deposited' => DB::table('aurum_wallets')->sum('total_deposited_usc'),
            'total_withdrawn' => DB::table('aurum_wallets')->sum('total_withdrawn_usc'),
            'total_pnl' => DB::table('aurum_wallets')->sum('total_pnl_usc'),
            'total_fees_paid' => DB::table('aurum_wallets')->sum('total_fees_paid_usc'),
        ];
        
        return view('app.admin.wallets.index', compact('wallets', 'stats'));
    }
    
    /**
     * Admin: View specific wallet with transactions
     */
    public function show($id)
    {
        $wallet = DB::table('aurum_wallets')
            ->leftJoin('aurum_users', 'aurum_wallets.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_wallets.*',
                'aurum_users.name as user_name',
                'aurum_users.email as user_email',
                'aurum_users.role as user_role'
            )
            ->where('aurum_wallets.id', $id)
            ->first();
        
        if (!$wallet) {
            return redirect()->route('app.admin.wallets')->withErrors(['error' => 'Wallet not found']);
        }
        
        $transactions = DB::table('aurum_transactions')
            ->where('wallet_id', $id)
            ->orderBy('id', 'desc')
            ->limit(100)
            ->get();
        
        return view('app.admin.wallets.show', compact('wallet', 'transactions'));
    }
    
    /**
     * Admin: Manual credit
     */
    public function credit(Request $request, $id, WalletService $walletService)
    {
        $validated = $request->validate([
            'amount_usdt' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
        ]);
        
        $wallet = DB::table('aurum_wallets')->find($id);
        if (!$wallet) {
            return back()->withErrors(['error' => 'Wallet not found']);
        }
        
        $amountUsc = (int)round($validated['amount_usdt'] * 100);
        
        $result = $walletService->credit(
            $wallet->aurum_user_id,
            $amountUsc,
            'adjustment',
            'Admin credit · ' . $validated['description'],
            ['admin_action' => 'manual_credit', 'admin_id' => \Auth::guard('aurum')->id() ?? 1]
        );
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', 
            "Credited \${$validated['amount_usdt']} · Ref: {$result['reference']}"
        );
    }
    
    /**
     * Admin: Manual debit
     */
    public function debit(Request $request, $id, WalletService $walletService)
    {
        $validated = $request->validate([
            'amount_usdt' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
        ]);
        
        $wallet = DB::table('aurum_wallets')->find($id);
        if (!$wallet) {
            return back()->withErrors(['error' => 'Wallet not found']);
        }
        
        $amountUsc = (int)round($validated['amount_usdt'] * 100);
        
        $result = $walletService->debit(
            $wallet->aurum_user_id,
            $amountUsc,
            'adjustment',
            'Admin debit · ' . $validated['description'],
            ['admin_action' => 'manual_debit', 'admin_id' => \Auth::guard('aurum')->id() ?? 1]
        );
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', 
            "Debited \${$validated['amount_usdt']} · Ref: {$result['reference']}"
        );
    }
    
    /**
     * Admin: Deposits list
     */
    public function deposits()
    {
        $deposits = DB::table('aurum_deposits')
            ->leftJoin('aurum_users', 'aurum_deposits.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_deposits.*',
                'aurum_users.name as user_name',
                'aurum_users.email as user_email'
            )
            ->orderBy('aurum_deposits.id', 'desc')
            ->limit(100)
            ->get();
        
        $stats = [
            'total' => DB::table('aurum_deposits')->count(),
            'pending' => DB::table('aurum_deposits')->where('status', 'pending')->count(),
            'approved' => DB::table('aurum_deposits')->where('status', 'approved')->count(),
            'rejected' => DB::table('aurum_deposits')->where('status', 'rejected')->count(),
            'total_amount' => DB::table('aurum_deposits')->where('status', 'approved')->sum('amount_usc'),
        ];
        
        return view('app.admin.deposits.index', compact('deposits', 'stats'));
    }
    
    /**
     * Admin: Approve deposit
     */
    public function approveDeposit($id, WalletService $walletService)
    {
        $deposit = DB::table('aurum_deposits')->find($id);
        if (!$deposit) {
            return back()->withErrors(['error' => 'Deposit not found']);
        }
        
        if ($deposit->status !== 'pending') {
            return back()->withErrors(['error' => 'Deposit already ' . $deposit->status]);
        }
        
        DB::beginTransaction();
        try {
            // Credit user wallet
            $result = $walletService->credit(
                $deposit->aurum_user_id,
                (int)$deposit->amount_usc,
                'deposit',
                'Deposit approved · ' . $deposit->reference,
                ['deposit_id' => $deposit->id]
            );
            
            if (isset($result['error'])) {
                DB::rollBack();
                return back()->withErrors(['error' => $result['error']]);
            }
            
            // Update deposit status
            DB::table('aurum_deposits')
                ->where('id', $id)
                ->update([
                    'status' => 'approved',
                    'approved_at' => now(),
                    'approved_by' => \Auth::guard('aurum')->id() ?? 1,
                    'transaction_reference' => $result['reference'],
                    'updated_at' => now(),
                ]);
            
            // Update wallet total_deposited
            DB::table('aurum_wallets')
                ->where('aurum_user_id', $deposit->aurum_user_id)
                ->update([
                    'total_deposited_usc' => DB::raw('total_deposited_usc + ' . $deposit->amount_usc),
                ]);
            
            DB::commit();
            
            return back()->with('success', "Deposit approved · \$" . ($deposit->amount_usc / 100) . " credited");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Admin: Reject deposit
     */
    public function rejectDeposit(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);
        
        DB::table('aurum_deposits')
            ->where('id', $id)
            ->update([
                'status' => 'rejected',
                'rejection_reason' => $validated['reason'],
                'updated_at' => now(),
            ]);
        
        return back()->with('success', 'Deposit rejected');
    }
    
    /**
     * Admin: Withdrawals list
     */
    public function withdrawals()
    {
        $withdrawals = DB::table('aurum_withdrawals')
            ->leftJoin('aurum_users', 'aurum_withdrawals.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_withdrawals.*',
                'aurum_users.name as user_name',
                'aurum_users.email as user_email'
            )
            ->orderBy('aurum_withdrawals.id', 'desc')
            ->limit(100)
            ->get();
        
        $stats = [
            'total' => DB::table('aurum_withdrawals')->count(),
            'pending' => DB::table('aurum_withdrawals')->where('status', 'pending')->count(),
            'approved' => DB::table('aurum_withdrawals')->where('status', 'approved')->count(),
            'completed' => DB::table('aurum_withdrawals')->where('status', 'completed')->count(),
            'rejected' => DB::table('aurum_withdrawals')->where('status', 'rejected')->count(),
            'total_amount' => DB::table('aurum_withdrawals')->whereIn('status', ['approved', 'completed'])->sum('amount_usc'),
        ];
        
        return view('app.admin.withdrawals.index', compact('withdrawals', 'stats'));
    }
}
