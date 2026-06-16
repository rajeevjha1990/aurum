<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Trading\P2PService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class P2PController extends Controller
{
    public function index(P2PService $p2pService)
    {
        $stats = $p2pService->getStats();
        
        $recentOffers = DB::table('aurum_p2p_offers')
            ->leftJoin('aurum_users', 'aurum_p2p_offers.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_p2p_offers.*',
                'aurum_users.name as user_name'
            )
            ->orderBy('aurum_p2p_offers.id', 'desc')
            ->limit(20)
            ->get();
        
        $recentTrades = DB::table('aurum_p2p_trades')
            ->leftJoin('aurum_users as maker', 'aurum_p2p_trades.maker_user_id', '=', 'maker.id')
            ->leftJoin('aurum_users as taker', 'aurum_p2p_trades.taker_user_id', '=', 'taker.id')
            ->select(
                'aurum_p2p_trades.*',
                'maker.name as maker_name',
                'taker.name as taker_name'
            )
            ->orderBy('aurum_p2p_trades.id', 'desc')
            ->limit(20)
            ->get();
        
        return view('app.admin.p2p.index', compact('stats', 'recentOffers', 'recentTrades'));
    }
    
    public function offers()
    {
        $offers = DB::table('aurum_p2p_offers')
            ->leftJoin('aurum_users', 'aurum_p2p_offers.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_p2p_offers.*',
                'aurum_users.name as user_name',
                'aurum_users.email as user_email'
            )
            ->orderBy('aurum_p2p_offers.id', 'desc')
            ->limit(100)
            ->get();
        
        return view('app.admin.p2p.offers', compact('offers'));
    }
    
    public function trades()
    {
        $trades = DB::table('aurum_p2p_trades')
            ->leftJoin('aurum_users as maker', 'aurum_p2p_trades.maker_user_id', '=', 'maker.id')
            ->leftJoin('aurum_users as taker', 'aurum_p2p_trades.taker_user_id', '=', 'taker.id')
            ->select(
                'aurum_p2p_trades.*',
                'maker.name as maker_name',
                'taker.name as taker_name'
            )
            ->orderBy('aurum_p2p_trades.id', 'desc')
            ->limit(100)
            ->get();
        
        return view('app.admin.p2p.trades', compact('trades'));
    }
    
    public function showTrade($id)
    {
        $trade = DB::table('aurum_p2p_trades')
            ->leftJoin('aurum_users as maker', 'aurum_p2p_trades.maker_user_id', '=', 'maker.id')
            ->leftJoin('aurum_users as taker', 'aurum_p2p_trades.taker_user_id', '=', 'taker.id')
            ->select(
                'aurum_p2p_trades.*',
                'maker.name as maker_name',
                'maker.email as maker_email',
                'taker.name as taker_name',
                'taker.email as taker_email'
            )
            ->where('aurum_p2p_trades.id', $id)
            ->first();
        
        if (!$trade) {
            return redirect()->route('app.admin.p2p')->withErrors(['error' => 'Trade not found']);
        }
        
        $offer = DB::table('aurum_p2p_offers')->find($trade->offer_id);
        $disputes = DB::table('aurum_p2p_disputes')->where('trade_id', $id)->get();
        
        return view('app.admin.p2p.trade-detail', compact('trade', 'offer', 'disputes'));
    }
    
    public function disputes()
    {
        $disputes = DB::table('aurum_p2p_disputes')
            ->leftJoin('aurum_p2p_trades', 'aurum_p2p_disputes.trade_id', '=', 'aurum_p2p_trades.id')
            ->leftJoin('aurum_users', 'aurum_p2p_disputes.raised_by_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_p2p_disputes.*',
                'aurum_p2p_trades.reference as trade_reference',
                'aurum_p2p_trades.amount_usc as trade_amount',
                'aurum_users.name as raised_by_name'
            )
            ->orderBy('aurum_p2p_disputes.id', 'desc')
            ->limit(100)
            ->get();
        
        $stats = [
            'total' => DB::table('aurum_p2p_disputes')->count(),
            'open' => DB::table('aurum_p2p_disputes')->where('status', 'open')->count(),
            'under_review' => DB::table('aurum_p2p_disputes')->where('status', 'under_review')->count(),
            'resolved' => DB::table('aurum_p2p_disputes')->whereIn('status', ['resolved_buyer', 'resolved_seller'])->count(),
        ];
        
        return view('app.admin.p2p.disputes', compact('disputes', 'stats'));
    }
    
    public function reputation()
    {
        $users = DB::table('aurum_p2p_reputation')
            ->leftJoin('aurum_users', 'aurum_p2p_reputation.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_p2p_reputation.*',
                'aurum_users.name as user_name',
                'aurum_users.email as user_email'
            )
            ->orderBy('aurum_p2p_reputation.total_trades', 'desc')
            ->limit(100)
            ->get();
        
        return view('app.admin.p2p.reputation', compact('users'));
    }
    
    /**
     * Show dispute detail
     */
    public function showDispute($id)
    {
        $dispute = DB::table("aurum_p2p_disputes")
            ->leftJoin("aurum_p2p_trades", "aurum_p2p_disputes.trade_id", "=", "aurum_p2p_trades.id")
            ->leftJoin("aurum_users as raiser", "aurum_p2p_disputes.raised_by_user_id", "=", "raiser.id")
            ->leftJoin("aurum_users as maker", "aurum_p2p_trades.maker_user_id", "=", "maker.id")
            ->leftJoin("aurum_users as taker", "aurum_p2p_trades.taker_user_id", "=", "taker.id")
            ->select(
                "aurum_p2p_disputes.*",
                "aurum_p2p_trades.reference as trade_reference",
                "aurum_p2p_trades.amount_usc as trade_amount",
                "aurum_p2p_trades.total_inr_paise as trade_total_inr",
                "aurum_p2p_trades.status as trade_status",
                "aurum_p2p_trades.trade_type",
                "aurum_p2p_trades.payment_utr",
                "raiser.name as raised_by_name",
                "maker.name as maker_name",
                "taker.name as taker_name"
            )
            ->where("aurum_p2p_disputes.id", $id)
            ->first();
        
        if (!$dispute) {
            return redirect()->route("app.admin.p2p.disputes")->withErrors(["error" => "Dispute not found"]);
        }
        
        return view("app.admin.p2p.dispute-detail", compact("dispute"));
    }
    
    /**
     * Resolve dispute
     */
    public function resolveDispute(Request $request, $id, P2PService $p2pService)
    {
        $validated = $request->validate([
            "resolution" => "required|in:buyer,seller",
            "notes" => "required|string|max:500",
        ]);
        
        $adminId = \Auth::guard("aurum")->id() ?? 1;
        
        $result = $p2pService->resolveDispute($id, $adminId, $validated["resolution"], $validated["notes"]);
        
        if (isset($result["error"])) {
            return back()->withErrors(["error" => $result["error"]]);
        }
        
        return back()->with("success", "Dispute resolved in favor of " . strtoupper($validated["resolution"]));
    }
    
    /**
     * Raise test dispute (for demo)
     */
    public function raiseTestDispute(Request $request, P2PService $p2pService)
    {
        $validated = $request->validate([
            "trade_id" => "required|integer|exists:aurum_p2p_trades,id",
            "user_id" => "required|integer|exists:aurum_users,id",
            "reason" => "required|in:payment_not_received,wrong_amount,fake_proof,partial_payment,other",
            "description" => "required|string|max:500",
        ]);
        
        $result = $p2pService->raiseDispute(
            $validated["trade_id"],
            $validated["user_id"],
            $validated["reason"],
            $validated["description"],
            []
        );
        
        if (isset($result["error"])) {
            return back()->withErrors(["error" => $result["error"]]);
        }
        
        return back()->with("success", "Dispute raised · " . $result["reference"]);
    }
    
    /**
     * Create test P2P offer
     */
    public function createTestOffer(Request $request, P2PService $p2pService)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:aurum_users,id',
            'type' => 'required|in:buy,sell',
            'amount_usc' => 'required|numeric|min:1',
            'price_per_usc_inr' => 'required|numeric|min:0.01',
        ]);
        
        $result = $p2pService->createOffer($validated['user_id'], [
            'type' => $validated['type'],
            'amount_usc' => $validated['amount_usc'],
            'min_trade_usc' => 1000,
            'max_trade_usc' => $validated['amount_usc'],
            'price_per_usc_inr' => $validated['price_per_usc_inr'],
            'payment_method' => 'upi',
            'payment_details' => 'test@upi',
            'terms' => 'Test offer for demo',
            'time_limit_minutes' => 15,
        ]);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', 
            "P2P offer created · {$result['reference']} · " .
            strtoupper($validated['type']) . " " . 
            $validated['amount_usc'] . " USC @ ₹" . 
            $validated['price_per_usc_inr']
        );
    }
}
