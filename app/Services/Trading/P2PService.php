<?php

namespace App\Services\Trading;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class P2PService
{
    private WalletService $walletService;
    
    // Platform fee: 0.5% of trade value
    const PLATFORM_FEE_PERCENT = 0.5;
    
    public function __construct()
    {
        $this->walletService = new WalletService();
    }
    
    // ============================================
    // OFFERS
    // ============================================
    
    /**
     * Create a P2P offer
     */
    public function createOffer(int $userId, array $data): array
    {
        // Validate user has KYC
        $user = DB::table('aurum_users')->find($userId);
        if (!$user) return ['error' => 'User not found'];
        if (!$user->is_kyc_verified) return ['error' => 'KYC required for P2P'];

        // PRICE BOUND VALIDATION (Admin set limits)
        $minPrice = \App\Services\SettingsService::get('p2p_min_price_inr', 0.82);
        $maxPrice = \App\Services\SettingsService::get('p2p_max_price_inr', 0.85);
        $priceInr = (float)$data['price_per_usc_inr'];
        if ($priceInr < $minPrice) return ['error' => 'Price below admin minimum ₹' . $minPrice];
        if ($priceInr > $maxPrice) return ['error' => 'Price above admin maximum ₹' . $maxPrice];
        
        // TRADE SIZE VALIDATION
        $minTradeUsdt = \App\Services\SettingsService::get('p2p_min_trade_usc', 1000);
        $maxTradeUsdt = \App\Services\SettingsService::get('p2p_max_trade_usc', 5000000);
        if ($data['amount_usc'] < $minTradeUsdt) return ['error' => 'Below admin minimum trade $' . $minTradeUsdt];
        if ($data['amount_usc'] > $maxTradeUsdt) return ['error' => 'Above admin maximum trade $' . $maxTradeUsdt];
        
        $amountUsc = (int)$data['amount_usc'];
        $minUsc = (int)($data['min_trade_usc'] ?? 1000);
        $maxUsc = (int)($data['max_trade_usc'] ?? $amountUsc);
        
        // For sell offers · check wallet balance + lock it
        if ($data['type'] === 'sell') {
            $balance = $this->walletService->getBalance($userId);
            if ($balance['balance_usc'] < $amountUsc) {
                return ['error' => 'Insufficient wallet balance · need $' . ($amountUsc/100)];
            }
        }
        
        DB::beginTransaction();
        try {
            $reference = 'P2P' . strtoupper(Str::random(10));
            
            $offerId = DB::table('aurum_p2p_offers')->insertGetId([
                'reference' => $reference,
                'aurum_user_id' => $userId,
                'type' => $data['type'],
                'amount_usc' => $amountUsc,
                'available_usc' => $amountUsc,
                'min_trade_usc' => $minUsc,
                'max_trade_usc' => $maxUsc,
                'price_per_usdt_inr' => $data['price_per_usc_inr'],
                'payment_methods' => $data['payment_method'] ?? 'upi',
                'payment_details' => $data['payment_details'] ?? null,
                'terms' => $data['terms'] ?? null,
                'time_limit_minutes' => $data['time_limit_minutes'] ?? 15,
                'status' => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // If sell · lock USDT in wallet
            if ($data['type'] === 'sell') {
                DB::table('aurum_wallets')
                    ->where('aurum_user_id', $userId)
                    ->update([
                        'locked_usc' => DB::raw('locked_usc + ' . $amountUsc),
                        'updated_at' => now(),
                    ]);
            }
            
            DB::commit();
            
            return [
                'success' => true,
                'offer_id' => $offerId,
                'reference' => $reference,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Cancel offer (return locked funds)
     */
    public function cancelOffer(int $offerId, int $userId): array
    {
        $offer = DB::table('aurum_p2p_offers')->find($offerId);
        if (!$offer) return ['error' => 'Offer not found'];
        if ($offer->aurum_user_id !== $userId) return ['error' => 'Not your offer'];
        if ($offer->status !== 'open') return ['error' => 'Cannot cancel · status: ' . $offer->status];
        
        // Check no active trades on this offer
        $activeTrades = DB::table('aurum_p2p_trades')
            ->where('offer_id', $offerId)
            ->whereIn('status', ['matched', 'awaiting_payment', 'payment_marked', 'disputed'])
            ->count();
        
        if ($activeTrades > 0) {
            return ['error' => 'Has active trades · resolve first'];
        }
        
        DB::beginTransaction();
        try {
            // Unlock funds for sell offers
            if ($offer->type === 'sell' && $offer->available_usc > 0) {
                DB::table('aurum_wallets')
                    ->where('aurum_user_id', $userId)
                    ->update([
                        'locked_usc' => DB::raw('locked_usc - ' . $offer->available_usc),
                        'updated_at' => now(),
                    ]);
            }
            
            DB::table('aurum_p2p_offers')
                ->where('id', $offerId)
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => now(),
                ]);
            
            DB::commit();
            return ['success' => true];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    // ============================================
    // TRADES (Matching)
    // ============================================
    
    /**
     * Take an offer · create trade
     */
    public function takeOffer(int $offerId, int $takerUserId, float $amountUsdt): array
    {
        $offer = DB::table('aurum_p2p_offers')->find($offerId);
        if (!$offer) return ['error' => 'Offer not found'];
        if ($offer->status !== 'open') return ['error' => 'Offer not available'];
        if ($offer->aurum_user_id === $takerUserId) return ['error' => 'Cannot take your own offer'];
        
        // Verify taker KYC
        $taker = DB::table('aurum_users')->find($takerUserId);
        if (!$taker->is_kyc_verified) return ['error' => 'KYC required for P2P'];
        
        $amountUsc = (int)round($amountUsdt * 100);
        
        if ($amountUsc < $offer->min_trade_usc) {
            return ['error' => 'Below minimum: $' . ($offer->min_trade_usc / 100)];
        }
        if ($amountUsc > $offer->max_trade_usc) {
            return ['error' => 'Above maximum: $' . ($offer->max_trade_usc / 100)];
        }
        if ($amountUsc > $offer->available_usc) {
            return ['error' => 'Insufficient offer balance · only $' . ($offer->available_usc / 100) . ' available'];
        }
        
        // Calculate INR amount (in paise)
        $totalInr = $amountUsc * (float)$offer->price_per_usdt_inr;
        $totalInrPaise = (int)round($totalInr * 100);
        
        // Determine trade type from taker's perspective
        // If offer is SELL (maker selling USDT) → taker is BUYING USDT
        // If offer is BUY (maker buying USDT) → taker is SELLING USDT
        $tradeType = $offer->type === 'sell' ? 'buy' : 'sell';
        
        // If taker is selling USDT · check + lock taker's balance
        if ($tradeType === 'sell') {
            $balance = $this->walletService->getBalance($takerUserId);
            if ($balance['balance_usc'] < $amountUsc) {
                return ['error' => 'Insufficient balance to sell'];
            }
        }
        
        DB::beginTransaction();
        try {
            $reference = 'TRD' . strtoupper(Str::random(10));
            
            // Determine maker/taker for storage clarity
            $sellerUserId = $tradeType === 'buy' ? $offer->aurum_user_id : $takerUserId;
            $buyerUserId = $tradeType === 'buy' ? $takerUserId : $offer->aurum_user_id;
            
            $tradeId = DB::table('aurum_p2p_trades')->insertGetId([
                'reference' => $reference,
                'offer_id' => $offerId,
                'maker_user_id' => $offer->aurum_user_id,
                'taker_user_id' => $takerUserId,
                'trade_type' => $tradeType,
                'amount_usc' => $amountUsc,
                'price_inr' => $offer->price_per_usdt_inr,
                'total_inr_paise' => $totalInrPaise,
                'payment_method' => $offer->payment_methods,
                'payment_details' => $offer->payment_details,
                'status' => 'awaiting_payment',
                'payment_deadline' => now()->addMinutes($offer->time_limit_minutes),
                'matched_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Reduce offer available amount
            DB::table('aurum_p2p_offers')
                ->where('id', $offerId)
                ->update([
                    'available_usc' => DB::raw('available_usc - ' . $amountUsc),
                    'updated_at' => now(),
                ]);
            
            // If offer fully consumed · mark completed
            $newAvailable = $offer->available_usc - $amountUsc;
            if ($newAvailable <= 0) {
                DB::table('aurum_p2p_offers')
                    ->where('id', $offerId)
                    ->update(['status' => 'completed']);
            }
            
            // If taker is selling · lock their USDT
            if ($tradeType === 'sell') {
                DB::table('aurum_wallets')
                    ->where('aurum_user_id', $takerUserId)
                    ->update([
                        'locked_usc' => DB::raw('locked_usc + ' . $amountUsc),
                        'updated_at' => now(),
                    ]);
            }
            
            DB::commit();
            
            return [
                'success' => true,
                'trade_id' => $tradeId,
                'reference' => $reference,
                'buyer_user_id' => $buyerUserId,
                'seller_user_id' => $sellerUserId,
                'total_inr' => $totalInr,
                'payment_deadline' => now()->addMinutes($offer->time_limit_minutes),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Buyer marks payment as sent
     */
    public function markPaymentSent(int $tradeId, int $userId, ?string $utr = null, ?string $proofUrl = null): array
    {
        $trade = DB::table('aurum_p2p_trades')->find($tradeId);
        if (!$trade) return ['error' => 'Trade not found'];
        if ($trade->status !== 'awaiting_payment') return ['error' => 'Cannot mark payment · status: ' . $trade->status];
        
        // Determine buyer
        $buyerUserId = $trade->trade_type === 'buy' ? $trade->taker_user_id : $trade->maker_user_id;
        if ($buyerUserId !== $userId) return ['error' => 'Only buyer can mark payment'];
        
        DB::table('aurum_p2p_trades')
            ->where('id', $tradeId)
            ->update([
                'status' => 'payment_marked',
                'payment_utr' => $utr,
                'payment_proof_url' => $proofUrl,
                'payment_marked_at' => now(),
                'updated_at' => now(),
            ]);
        
        return ['success' => true, 'status' => 'payment_marked'];
    }
    
    /**
     * Seller confirms payment received · USDT released to buyer
     */
    public function confirmPaymentAndRelease(int $tradeId, int $userId): array
    {
        $trade = DB::table('aurum_p2p_trades')->find($tradeId);
        if (!$trade) return ['error' => 'Trade not found'];
        if (!in_array($trade->status, ['payment_marked', 'awaiting_payment'])) {
            return ['error' => 'Cannot release · status: ' . $trade->status];
        }
        
        // Determine seller (opposite of buyer)
        $sellerUserId = $trade->trade_type === 'buy' ? $trade->maker_user_id : $trade->taker_user_id;
        $buyerUserId = $trade->trade_type === 'buy' ? $trade->taker_user_id : $trade->maker_user_id;
        
        if ($sellerUserId !== $userId) return ['error' => 'Only seller can release'];
        
        DB::beginTransaction();
        try {
            // Unlock seller's locked USDT
            DB::table('aurum_wallets')
                ->where('aurum_user_id', $sellerUserId)
                ->update([
                    'locked_usc' => DB::raw('locked_usc - ' . $trade->amount_usc),
                    'updated_at' => now(),
                ]);
            
            // Debit seller's wallet
            $debitResult = $this->walletService->debit(
                $sellerUserId,
                (int)$trade->amount_usc,
                'adjustment',
                "P2P trade · sold to buyer · {$trade->reference}",
                ['trade_id' => $tradeId, 'action' => 'p2p_release']
            );
            
            if (isset($debitResult['error'])) {
                DB::rollBack();
                return ['error' => 'Debit failed: ' . $debitResult['error']];
            }
            
            // Calculate platform fee
            $feeUsc = (int)round($trade->amount_usc * self::PLATFORM_FEE_PERCENT / 100);
            $netToBuyerUsc = $trade->amount_usc - $feeUsc;
            
            // Credit buyer (minus fee)
            $creditResult = $this->walletService->credit(
                $buyerUserId,
                $netToBuyerUsc,
                'adjustment',
                "P2P trade · received from seller · {$trade->reference}",
                ['trade_id' => $tradeId, 'action' => 'p2p_receive', 'fee' => $feeUsc]
            );
            
            if (isset($creditResult['error'])) {
                DB::rollBack();
                return ['error' => 'Credit failed: ' . $creditResult['error']];
            }
            
            // Mark trade completed
            DB::table('aurum_p2p_trades')
                ->where('id', $tradeId)
                ->update([
                    'status' => 'completed',
                    'payment_confirmed_at' => now(),
                    'completed_at' => now(),
                    'updated_at' => now(),
                ]);
            
            // Update reputation for both users
            $this->updateReputation($sellerUserId, 'completed');
            $this->updateReputation($buyerUserId, 'completed');
            
            DB::commit();
            
            return [
                'success' => true,
                'fee_usc' => $feeUsc,
                'net_to_buyer_usc' => $netToBuyerUsc,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Cancel trade (returns locks)
     */
    public function cancelTrade(int $tradeId, int $userId, string $reason): array
    {
        $trade = DB::table('aurum_p2p_trades')->find($tradeId);
        if (!$trade) return ['error' => 'Trade not found'];
        if ($trade->status === 'completed') return ['error' => 'Already completed'];
        if ($trade->status === 'cancelled') return ['error' => 'Already cancelled'];
        
        DB::beginTransaction();
        try {
            $sellerUserId = $trade->trade_type === 'buy' ? $trade->maker_user_id : $trade->taker_user_id;
            
            // Unlock seller's USDT
            DB::table('aurum_wallets')
                ->where('aurum_user_id', $sellerUserId)
                ->update([
                    'locked_usc' => DB::raw('locked_usc - ' . $trade->amount_usc),
                    'updated_at' => now(),
                ]);
            
            // Return USDT to offer's available pool
            DB::table('aurum_p2p_offers')
                ->where('id', $trade->offer_id)
                ->update([
                    'available_usc' => DB::raw('available_usc + ' . $trade->amount_usc),
                    'status' => 'open',
                    'updated_at' => now(),
                ]);
            
            // Mark trade cancelled
            DB::table('aurum_p2p_trades')
                ->where('id', $tradeId)
                ->update([
                    'status' => 'cancelled',
                    'cancellation_reason' => $reason,
                    'cancelled_at' => now(),
                    'updated_at' => now(),
                ]);
            
            // Update reputation
            $this->updateReputation($trade->taker_user_id, 'cancelled');
            
            DB::commit();
            return ['success' => true];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Update user reputation
     */
    private function updateReputation(int $userId, string $eventType): void
    {
        $rep = DB::table('aurum_p2p_reputation')->where('aurum_user_id', $userId)->first();
        
        if (!$rep) {
            DB::table('aurum_p2p_reputation')->insert([
                'aurum_user_id' => $userId,
                'total_trades' => 1,
                'completed_trades' => $eventType === 'completed' ? 1 : 0,
                'cancelled_trades' => $eventType === 'cancelled' ? 1 : 0,
                'disputed_trades' => $eventType === 'disputed' ? 1 : 0,
                'completion_rate' => $eventType === 'completed' ? 100 : 0,
                'last_trade_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $updates = [
                'total_trades' => DB::raw('total_trades + 1'),
                'last_trade_at' => now(),
                'updated_at' => now(),
            ];
            
            if ($eventType === 'completed') $updates['completed_trades'] = DB::raw('completed_trades + 1');
            if ($eventType === 'cancelled') $updates['cancelled_trades'] = DB::raw('cancelled_trades + 1');
            if ($eventType === 'disputed') $updates['disputed_trades'] = DB::raw('disputed_trades + 1');
            
            DB::table('aurum_p2p_reputation')
                ->where('aurum_user_id', $userId)
                ->update($updates);
            
            // Recalculate completion rate
            $rep = DB::table('aurum_p2p_reputation')->where('aurum_user_id', $userId)->first();
            $rate = $rep->total_trades > 0 ? round(($rep->completed_trades / $rep->total_trades) * 100, 2) : 0;
            DB::table('aurum_p2p_reputation')
                ->where('aurum_user_id', $userId)
                ->update(['completion_rate' => $rate]);
        }
    }
    
    /**
     * Get user reputation
     */
    public function getReputation(int $userId): ?object
    {
        return DB::table('aurum_p2p_reputation')->where('aurum_user_id', $userId)->first();
    }
    
    /**
     * Raise dispute on a trade
     */
    public function raiseDispute(int $tradeId, int $userId, string $reason, string $description, array $evidenceUrls = []): array
    {
        $trade = DB::table('aurum_p2p_trades')->find($tradeId);
        if (!$trade) return ['error' => 'Trade not found'];
        
        if (!in_array($trade->status, ['awaiting_payment', 'payment_marked'])) {
            return ['error' => 'Cannot dispute · status: ' . $trade->status];
        }
        
        // Verify user is party to trade
        if ($userId !== $trade->maker_user_id && $userId !== $trade->taker_user_id) {
            return ['error' => 'Only parties to trade can dispute'];
        }
        
        // Check if dispute already exists
        $exists = DB::table('aurum_p2p_disputes')
            ->where('trade_id', $tradeId)
            ->whereNotIn('status', ['closed', 'resolved_buyer', 'resolved_seller'])
            ->exists();
        if ($exists) return ['error' => 'Active dispute already exists for this trade'];
        
        DB::beginTransaction();
        try {
            $reference = 'DSP' . strtoupper(\Illuminate\Support\Str::random(10));
            
            $disputeId = DB::table('aurum_p2p_disputes')->insertGetId([
                'reference' => $reference,
                'trade_id' => $tradeId,
                'raised_by_user_id' => $userId,
                'reason' => $reason,
                'description' => $description,
                'evidence_urls' => json_encode($evidenceUrls),
                'status' => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Mark trade as disputed
            DB::table('aurum_p2p_trades')
                ->where('id', $tradeId)
                ->update([
                    'status' => 'disputed',
                    'updated_at' => now(),
                ]);
            
            // Update reputation
            $this->updateReputation($trade->maker_user_id, 'disputed');
            $this->updateReputation($trade->taker_user_id, 'disputed');
            
            DB::commit();
            
            return [
                'success' => true,
                'dispute_id' => $disputeId,
                'reference' => $reference,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Admin resolves dispute · in favor of buyer or seller
     */
    public function resolveDispute(int $disputeId, int $adminUserId, string $resolution, string $adminNotes): array
    {
        // resolution: 'buyer' or 'seller'
        if (!in_array($resolution, ['buyer', 'seller'])) {
            return ['error' => 'Resolution must be buyer or seller'];
        }
        
        $dispute = DB::table('aurum_p2p_disputes')->find($disputeId);
        if (!$dispute) return ['error' => 'Dispute not found'];
        if ($dispute->status !== 'open' && $dispute->status !== 'under_review') {
            return ['error' => 'Dispute already resolved'];
        }
        
        $trade = DB::table('aurum_p2p_trades')->find($dispute->trade_id);
        if (!$trade) return ['error' => 'Trade not found'];
        
        DB::beginTransaction();
        try {
            $sellerUserId = $trade->trade_type === 'buy' ? $trade->maker_user_id : $trade->taker_user_id;
            $buyerUserId = $trade->trade_type === 'buy' ? $trade->taker_user_id : $trade->maker_user_id;
            
            if ($resolution === 'buyer') {
                // Buyer wins · release USDT to buyer (seller loses USDT)
                
                // Unlock seller's USDT
                DB::table('aurum_wallets')
                    ->where('aurum_user_id', $sellerUserId)
                    ->update([
                        'locked_usc' => DB::raw('locked_usc - ' . $trade->amount_usc),
                        'updated_at' => now(),
                    ]);
                
                // Debit seller
                $this->walletService->debit(
                    $sellerUserId,
                    (int)$trade->amount_usc,
                    'adjustment',
                    "P2P dispute resolved · admin gave to buyer · trade {$trade->reference}",
                    ['trade_id' => $trade->id, 'dispute_id' => $disputeId]
                );
                
                // Calculate fee
                $feeUsc = (int)round($trade->amount_usc * self::PLATFORM_FEE_PERCENT / 100);
                $netToBuyerUsc = $trade->amount_usc - $feeUsc;
                
                // Credit buyer
                $this->walletService->credit(
                    $buyerUserId,
                    $netToBuyerUsc,
                    'adjustment',
                    "P2P dispute resolved in your favor · trade {$trade->reference}",
                    ['trade_id' => $trade->id, 'dispute_id' => $disputeId, 'fee' => $feeUsc]
                );
                
                $newDisputeStatus = 'resolved_buyer';
                $newTradeStatus = 'completed';
                
                // Update reputation
                $this->incrementReputationField($buyerUserId, 'disputes_won');
                $this->incrementReputationField($sellerUserId, 'disputes_lost');
                
            } else {
                // Seller wins · return USDT to seller (cancel trade)
                
                // Unlock seller's USDT (return to balance)
                DB::table('aurum_wallets')
                    ->where('aurum_user_id', $sellerUserId)
                    ->update([
                        'locked_usc' => DB::raw('locked_usc - ' . $trade->amount_usc),
                        'updated_at' => now(),
                    ]);
                
                $newDisputeStatus = 'resolved_seller';
                $newTradeStatus = 'cancelled';
                
                // Update reputation
                $this->incrementReputationField($sellerUserId, 'disputes_won');
                $this->incrementReputationField($buyerUserId, 'disputes_lost');
            }
            
            // Update dispute
            DB::table('aurum_p2p_disputes')
                ->where('id', $disputeId)
                ->update([
                    'status' => $newDisputeStatus,
                    'admin_resolution' => $adminNotes,
                    'resolved_by' => $adminUserId,
                    'resolved_at' => now(),
                    'updated_at' => now(),
                ]);
            
            // Update trade
            DB::table('aurum_p2p_trades')
                ->where('id', $trade->id)
                ->update([
                    'status' => $newTradeStatus,
                    'updated_at' => now(),
                ]);
            
            DB::commit();
            
            return [
                'success' => true,
                'resolution' => $resolution,
                'dispute_status' => $newDisputeStatus,
                'trade_status' => $newTradeStatus,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Helper to increment reputation field
     */
    private function incrementReputationField(int $userId, string $field): void
    {
        DB::table('aurum_p2p_reputation')
            ->where('aurum_user_id', $userId)
            ->update([
                $field => DB::raw($field . ' + 1'),
                'updated_at' => now(),
            ]);
    }
    
    /**
     * Get P2P stats
     */
    public function getStats(): array
    {
        return [
            'total_offers' => DB::table('aurum_p2p_offers')->count(),
            'open_offers' => DB::table('aurum_p2p_offers')->where('status', 'open')->count(),
            'total_trades' => DB::table('aurum_p2p_trades')->count(),
            'completed_trades' => DB::table('aurum_p2p_trades')->where('status', 'completed')->count(),
            'active_trades' => DB::table('aurum_p2p_trades')->whereIn('status', ['matched', 'awaiting_payment', 'payment_marked'])->count(),
            'disputed_trades' => DB::table('aurum_p2p_trades')->where('status', 'disputed')->count(),
            'total_volume_usc' => DB::table('aurum_p2p_trades')->where('status', 'completed')->sum('amount_usc'),
            'open_disputes' => DB::table('aurum_p2p_disputes')->where('status', 'open')->count(),
        ];
    }
}
