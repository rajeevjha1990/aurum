<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Trading\P2PService;
use App\Services\Trading\WalletService;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class P2PUserController extends Controller
{
    /**
     * Get current user ID via aurum guard
     */
    private function userId(): int
    {
        return \Auth::guard('aurum')->id() ?? 0;
    }
    
    /**
     * Marketplace · browse offers
     */
    public function marketplace()
    {
        $userId = $this->userId();
        
        // Filter type (default both)
        $filterType = request('type', 'all');
        $filterMethod = request('method', 'all');
        
        $query = DB::table('aurum_p2p_offers')
            ->leftJoin('aurum_users', 'aurum_p2p_offers.aurum_user_id', '=', 'aurum_users.id')
            ->leftJoin('aurum_p2p_reputation', 'aurum_p2p_offers.aurum_user_id', '=', 'aurum_p2p_reputation.aurum_user_id')
            ->select(
                'aurum_p2p_offers.*',
                'aurum_users.name as maker_name',
                'aurum_p2p_reputation.completion_rate',
                'aurum_p2p_reputation.total_trades'
            )
            ->where('aurum_p2p_offers.status', 'open')
            ->where('aurum_p2p_offers.aurum_user_id', '!=', $userId); // Hide own offers
        
        if ($filterType !== 'all') {
            $query->where('aurum_p2p_offers.type', $filterType);
        }
        if ($filterMethod !== 'all') {
            $query->where('aurum_p2p_offers.payment_methods', $filterMethod);
        }
        
        $offers = $query->orderBy('aurum_p2p_offers.price_per_usdt_inr', 'asc')->limit(50)->get();
        
        $priceMin = SettingsService::get('p2p_min_price_inr', 0.82);
        $priceMax = SettingsService::get('p2p_max_price_inr', 0.85);
        
        return view('app.user.p2p.marketplace', compact('offers', 'filterType', 'filterMethod', 'priceMin', 'priceMax'));
    }
    
    /**
     * Show create offer form
     */
    public function createOffer(WalletService $walletService)
    {
        $userId = $this->userId();
        $balance = $walletService->getBalance($userId);
        
        $minPrice = SettingsService::get('p2p_min_price_inr', 0.82);
        $maxPrice = SettingsService::get('p2p_max_price_inr', 0.85);
        $minTrade = SettingsService::get('p2p_min_trade_usc', 1000);
        $maxTrade = SettingsService::get('p2p_max_trade_usc', 5000000);
        $timeout = SettingsService::get('p2p_payment_timeout_min', 15);
        
        return view('app.user.p2p.create-offer', compact('balance', 'minPrice', 'maxPrice', 'minTrade', 'maxTrade', 'timeout'));
    }
    
    /**
     * Store new offer
     */
    public function storeOffer(Request $request, P2PService $p2pService)
    {
        $validated = $request->validate([
            'type' => 'required|in:buy,sell',
            'amount_usc' => 'required|integer|min:1',
            'price_per_usc_inr' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:upi,bank_transfer,imps,neft,cash',
            'payment_details' => 'required|string|max:500',
            'terms' => 'nullable|string|max:1000',
            'min_trade_usc' => 'nullable|integer|min:1',
        ]);
        
        $userId = $this->userId();
        if (!$userId) return back()->withErrors(['error' => 'Not logged in']);
        
        $result = $p2pService->createOffer($userId, [
            'type' => $validated['type'],
            'amount_usc' => $validated['amount_usc'],
            'min_trade_usc' => $validated['min_trade_usc'] ?? 1000,
            'max_trade_usc' => $validated['amount_usc'],
            'price_per_usc_inr' => $validated['price_per_usc_inr'],
            'payment_method' => $validated['payment_method'],
            'payment_details' => $validated['payment_details'],
            'terms' => $validated['terms'] ?? null,
            'time_limit_minutes' => 15,
        ]);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']])->withInput();
        }
        
        return redirect()->route('app.user.p2p.my-offers')->with('success', 'Offer created · ' . $result['reference']);
    }
    
    /**
     * Cancel own offer
     */
    public function cancelOffer($id, P2PService $p2pService)
    {
        $userId = $this->userId();
        $result = $p2pService->cancelOffer($id, $userId);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', 'Offer cancelled · Funds unlocked');
    }
    
    /**
     * View offer detail (preparing to take)
     */
    public function viewOffer($id, WalletService $walletService)
    {
        $userId = $this->userId();
        
        $offer = DB::table('aurum_p2p_offers')
            ->leftJoin('aurum_users', 'aurum_p2p_offers.aurum_user_id', '=', 'aurum_users.id')
            ->leftJoin('aurum_p2p_reputation', 'aurum_p2p_offers.aurum_user_id', '=', 'aurum_p2p_reputation.aurum_user_id')
            ->select(
                'aurum_p2p_offers.*',
                'aurum_users.name as maker_name',
                'aurum_users.email as maker_email',
                'aurum_p2p_reputation.completion_rate',
                'aurum_p2p_reputation.total_trades',
                'aurum_p2p_reputation.rating'
            )
            ->where('aurum_p2p_offers.id', $id)
            ->first();
        
        if (!$offer) {
            return redirect()->route('app.user.p2p.marketplace')->withErrors(['error' => 'Offer not found']);
        }
        
        $balance = $walletService->getBalance($userId);
        
        return view('app.user.p2p.view-offer', compact('offer', 'balance'));
    }
    
    /**
     * Take offer (initiate trade)
     */
    public function takeOffer(Request $request, $id, P2PService $p2pService)
    {
        $validated = $request->validate([
            'amount_usc' => 'required|integer|min:1',
        ]);
        
        $userId = $this->userId();
        $result = $p2pService->takeOffer($id, $userId, $validated['amount_usc']);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return redirect()->route('app.user.p2p.trade-detail', $result['trade_id'])
            ->with('success', 'Trade started · Reference: ' . $result['reference']);
    }
    
    /**
     * My offers
     */
    public function myOffers()
    {
        $userId = $this->userId();
        
        $offers = DB::table('aurum_p2p_offers')
            ->where('aurum_user_id', $userId)
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get();
        
        return view('app.user.p2p.my-offers', compact('offers'));
    }
    
    /**
     * My trades
     */
    public function myTrades()
    {
        $userId = $this->userId();
        
        $trades = DB::table('aurum_p2p_trades')
            ->leftJoin('aurum_users as maker', 'aurum_p2p_trades.maker_user_id', '=', 'maker.id')
            ->leftJoin('aurum_users as taker', 'aurum_p2p_trades.taker_user_id', '=', 'taker.id')
            ->select(
                'aurum_p2p_trades.*',
                'maker.name as maker_name',
                'taker.name as taker_name'
            )
            ->where(function ($q) use ($userId) {
                $q->where('maker_user_id', $userId)->orWhere('taker_user_id', $userId);
            })
            ->orderBy('aurum_p2p_trades.id', 'desc')
            ->limit(50)
            ->get();
        
        return view('app.user.p2p.my-trades', compact('trades', 'userId'));
    }
    
    /**
     * Trade detail (active trade actions)
     */
    public function tradeDetail($id)
    {
        $userId = $this->userId();
        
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
            return redirect()->route('app.user.p2p.my-trades')->withErrors(['error' => 'Trade not found']);
        }
        
        // Verify user is party
        if ($trade->maker_user_id !== $userId && $trade->taker_user_id !== $userId) {
            return redirect()->route('app.user.p2p.my-trades')->withErrors(['error' => 'Not authorized']);
        }
        
        // Determine role
        $isBuyer = ($trade->trade_type === 'buy' && $userId === $trade->taker_user_id) || 
                   ($trade->trade_type === 'sell' && $userId === $trade->maker_user_id);
        $role = $isBuyer ? 'buyer' : 'seller';
        
        return view('app.user.p2p.trade-detail', compact('trade', 'userId', 'role'));
    }
    
    /**
     * Buyer marks payment sent
     */
    public function markPayment(Request $request, $id, P2PService $p2pService)
    {
        $validated = $request->validate([
            'utr' => 'nullable|string|max:100',
        ]);
        
        $userId = $this->userId();
        $result = $p2pService->markPaymentSent($id, $userId, $validated['utr'] ?? null);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', 'Payment marked as sent · Waiting for seller confirmation');
    }
    
    /**
     * Seller releases USC
     */
    public function releaseUsc($id, P2PService $p2pService)
    {
        $userId = $this->userId();
        $result = $p2pService->confirmPaymentAndRelease($id, $userId);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', 'USC released · Trade completed');
    }
    
    /**
     * Cancel trade
     */
    public function cancelTrade(Request $request, $id, P2PService $p2pService)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:255',
        ]);
        
        $userId = $this->userId();
        $result = $p2pService->cancelTrade($id, $userId, $validated['reason']);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', 'Trade cancelled');
    }
    
    /**
     * Raise dispute
     */
    public function raiseDispute(Request $request, $id, P2PService $p2pService)
    {
        $validated = $request->validate([
            'reason' => 'required|in:payment_not_received,wrong_amount,fake_proof,partial_payment,other',
            'description' => 'required|string|max:500',
        ]);
        
        $userId = $this->userId();
        $result = $p2pService->raiseDispute($id, $userId, $validated['reason'], $validated['description'], []);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', 'Dispute raised · Admin will review · ' . $result['reference']);
    }
}
