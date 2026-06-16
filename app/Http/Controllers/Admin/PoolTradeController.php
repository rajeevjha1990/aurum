<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Trading\PoolTradeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PoolTradeController extends Controller
{
    private function adminId(): int
    {
        return \Auth::guard('aurum')->id() ?? 1;
    }
    
    public function index(Request $request, PoolTradeService $service)
    {
        $status = $request->get('status');
        
        $query = DB::table('aurum_pool_trades')
            ->leftJoin('aurum_users as approver', 'aurum_pool_trades.approved_by', '=', 'approver.id')
            ->select('aurum_pool_trades.*', 'approver.name as approver_name')
            ->orderBy('aurum_pool_trades.id', 'desc');
        
        if ($status) $query->where('aurum_pool_trades.status', $status);
        
        $poolTrades = $query->limit(50)->get();
        
        // Stats
        $stats = [
            'pending' => DB::table('aurum_pool_trades')->where('status', 'pending_approval')->count(),
            'approved' => DB::table('aurum_pool_trades')->where('status', 'approved')->count(),
            'open' => DB::table('aurum_pool_trades')->where('status', 'open')->count(),
            'closed_today' => DB::table('aurum_pool_trades')->where('status', 'closed')->whereDate('closed_at', today())->count(),
            'total_pnl_today' => DB::table('aurum_pool_trades')->where('status', 'closed')->whereDate('closed_at', today())->sum('total_pnl_usc'),
            'pending_exits' => DB::table('aurum_pool_exit_requests')->where('status', 'pending')->count(),
        ];
        
        // Live eligible users (for manual place)
        $eligibleNow = $service->detectEligibleUsers();
        $compositionNow = !empty($eligibleNow) ? $service->calculatePoolComposition($eligibleNow) : null;
        
        // Current market price
        $currentPrice = DB::table('aurum_mt5_ticks')
            ->orderBy('id', 'desc')
            ->first();
        
        return view('app.admin.pool-trades.index', compact('poolTrades', 'stats', 'eligibleNow', 'compositionNow', 'currentPrice', 'status'));
    }
    
    public function show($id)
    {
        $poolTrade = DB::table('aurum_pool_trades')
            ->leftJoin('aurum_users as approver', 'aurum_pool_trades.approved_by', '=', 'approver.id')
            ->select('aurum_pool_trades.*', 'approver.name as approver_name')
            ->where('aurum_pool_trades.id', $id)
            ->first();
        
        if (!$poolTrade) abort(404);
        
        $members = json_decode($poolTrade->member_snapshot, true) ?? [];
        
        $virtualTrades = DB::table('aurum_virtual_trades')
            ->leftJoin('aurum_users', 'aurum_virtual_trades.aurum_user_id', '=', 'aurum_users.id')
            ->where('pool_trade_id', $id)
            ->select('aurum_virtual_trades.*', 'aurum_users.name as user_name')
            ->get();
        
        return view('app.admin.pool-trades.show', compact('poolTrade', 'members', 'virtualTrades'));
    }
    
    public function placeForm(PoolTradeService $service)
    {
        $eligibleNow = $service->detectEligibleUsers();
        $compositionNow = !empty($eligibleNow) ? $service->calculatePoolComposition($eligibleNow) : null;
        $currentPrice = DB::table('aurum_mt5_ticks')->orderBy('id', 'desc')->first();
        
        return view('app.admin.pool-trades.place', compact('eligibleNow', 'compositionNow', 'currentPrice'));
    }
    
    public function placeManual(Request $request, PoolTradeService $service)
    {
        $validated = $request->validate([
            'direction' => 'required|in:buy,sell',
            'entry_price' => 'required|numeric',
            'sl_price' => 'nullable|numeric',
            'tp_price' => 'nullable|numeric',
        ]);
        
        $result = $service->createPoolTradeProposal($validated);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return redirect()->route('app.admin.pool-trades.show', $result['pool_trade_id'])
            ->with('success', "Pool trade proposal created · {$result['composition']['eligible_count']} members · lot {$result['composition']['pool_lot_size']}");
    }
    
    public function approve($id, PoolTradeService $service)
    {
        $result = $service->approvePoolTrade((int)$id, $this->adminId());
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', "Approved · Magic " . $result['magic_number'] . " · Place on MT5 manually · then mark executed");
    }
    
    public function reject(Request $request, $id, PoolTradeService $service)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);
        
        $result = $service->rejectPoolTrade((int)$id, $this->adminId(), $validated['reason']);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', 'Pool trade rejected');
    }
    
    public function markExecuted(Request $request, $id, PoolTradeService $service)
    {
        $validated = $request->validate([
            'mt5_ticket' => 'required|integer',
            'execution_price' => 'required|numeric',
        ]);
        
        $result = $service->markExecuted((int)$id, $validated['mt5_ticket'], $validated['execution_price']);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', $result['message']);
    }
    
    public function closeManual(Request $request, $id, PoolTradeService $service)
    {
        $validated = $request->validate([
            'exit_price' => 'required|numeric',
        ]);
        
        $result = $service->closePoolTrade((int)$id, $validated['exit_price']);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', sprintf('Pool closed · Distributed to %d members · Net P&L: %s%d USC · Fees: %d USC',
            $result['distributed_to'], $result['total_net_pnl'] >= 0 ? '+' : '', $result['total_net_pnl'], $result['total_fees']
        ));
    }
    
    public function exitRequests(Request $request)
    {
        $status = $request->get('status', 'pending');
        
        $requests = DB::table('aurum_pool_exit_requests')
            ->join('aurum_users', 'aurum_pool_exit_requests.aurum_user_id', '=', 'aurum_users.id')
            ->join('aurum_pool_trades', 'aurum_pool_exit_requests.pool_trade_id', '=', 'aurum_pool_trades.id')
            ->join('aurum_virtual_trades', 'aurum_pool_exit_requests.virtual_trade_id', '=', 'aurum_virtual_trades.id')
            ->select(
                'aurum_pool_exit_requests.*',
                'aurum_users.name as user_name',
                'aurum_pool_trades.reference as pool_reference',
                'aurum_pool_trades.direction as pool_direction',
                'aurum_pool_trades.lot_size as pool_lot',
                'aurum_pool_trades.entry_price as pool_entry',
                'aurum_pool_trades.status as pool_status',
                'aurum_virtual_trades.lot_size as virtual_lot',
                'aurum_virtual_trades.margin_locked_usc',
                'aurum_virtual_trades.floating_pnl_usc'
            )
            ->where('aurum_pool_exit_requests.status', $status)
            ->orderBy('aurum_pool_exit_requests.id', 'desc')
            ->limit(50)
            ->get();
        
        return view('app.admin.pool-trades.exit-requests', compact('requests', 'status'));
    }
    
    public function buyOut(Request $request, $exitId, PoolTradeService $service)
    {
        $validated = $request->validate([
            'response' => 'nullable|string|max:500',
        ]);
        
        $result = $service->buyOutUser((int)$exitId, $this->adminId(), $validated['response'] ?? '');
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', sprintf('User bought out · Net payout: %d USC · Fee: %d USC', $result['net_payout_usc'], $result['fee_usc']));
    }
    
    public function denyExit(Request $request, $exitId, PoolTradeService $service)
    {
        $validated = $request->validate([
            'response' => 'required|string|max:500',
        ]);
        
        $result = $service->denyExit((int)$exitId, $this->adminId(), $validated['response']);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', 'Exit request denied');
    }
}
