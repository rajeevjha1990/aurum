<?php

namespace App\Services\Trading;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class WalletService
{
    /**
     * Get or create wallet for user
     */
    public function getWallet(int $userId): object
    {
        $wallet = DB::table('aurum_wallets')->where('aurum_user_id', $userId)->first();
        
        if (!$wallet) {
            $walletId = DB::table('aurum_wallets')->insertGetId([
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
            $wallet = DB::table('aurum_wallets')->find($walletId);
        }
        
        return $wallet;
    }
    
    /**
     * Credit wallet (add money) · WITH transaction record
     */
    public function credit(int $userId, int $amountUsc, string $type, string $description = '', array $metadata = []): array
    {
        if ($amountUsc <= 0) {
            return ['error' => 'Amount must be positive'];
        }
        
        DB::beginTransaction();
        try {
            $wallet = $this->getWallet($userId);
            $balanceBefore = (int)$wallet->balance_usc;
            $balanceAfter = $balanceBefore + $amountUsc;
            
            // Update wallet
            DB::table('aurum_wallets')
                ->where('id', $wallet->id)
                ->update([
                    'balance_usc' => $balanceAfter,
                    'total_pnl_usc' => $type === 'trade_pnl' ? DB::raw('total_pnl_usc + ' . $amountUsc) : DB::raw('total_pnl_usc'),
                    'last_transaction_at' => now(),
                    'updated_at' => now(),
                ]);
            
            // Record transaction
            $reference = 'TXN' . strtoupper(Str::random(10));
            DB::table('aurum_transactions')->insert([
                'reference' => $reference,
                'aurum_user_id' => $userId,
                'wallet_id' => $wallet->id,
                'type' => $type,
                'direction' => 'credit',
                'amount_usc' => $amountUsc,
                'balance_before_usc' => $balanceBefore,
                'balance_after_usc' => $balanceAfter,
                'description' => $description,
                'metadata' => json_encode($metadata),
                'status' => 'completed',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            DB::commit();
            
            return [
                'success' => true,
                'reference' => $reference,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'amount' => $amountUsc,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Debit wallet (deduct money) · WITH transaction record
     */
    public function debit(int $userId, int $amountUsc, string $type, string $description = '', array $metadata = []): array
    {
        if ($amountUsc <= 0) {
            return ['error' => 'Amount must be positive'];
        }
        
        DB::beginTransaction();
        try {
            $wallet = $this->getWallet($userId);
            $balanceBefore = (int)$wallet->balance_usc;
            
            // Trade P&L can go negative · other types cannot
            if ($type !== 'trade_pnl' && $balanceBefore < $amountUsc) {
                DB::rollBack();
                return ['error' => 'Insufficient balance · have ' . ($balanceBefore/100) . ' need ' . ($amountUsc/100)];
            }
            
            $balanceAfter = $balanceBefore - $amountUsc;
            
            DB::table('aurum_wallets')
                ->where('id', $wallet->id)
                ->update([
                    'balance_usc' => $balanceAfter,
                    'total_fees_paid_usc' => in_array($type, ['fee_charge', 'tax_deduction']) ? DB::raw('total_fees_paid_usc + ' . $amountUsc) : DB::raw('total_fees_paid_usc'),
                    'last_transaction_at' => now(),
                    'updated_at' => now(),
                ]);
            
            $reference = 'TXN' . strtoupper(Str::random(10));
            DB::table('aurum_transactions')->insert([
                'reference' => $reference,
                'aurum_user_id' => $userId,
                'wallet_id' => $wallet->id,
                'type' => $type,
                'direction' => 'debit',
                'amount_usc' => $amountUsc,
                'balance_before_usc' => $balanceBefore,
                'balance_after_usc' => $balanceAfter,
                'description' => $description,
                'metadata' => json_encode($metadata),
                'status' => 'completed',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            DB::commit();
            
            return [
                'success' => true,
                'reference' => $reference,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'amount' => $amountUsc,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Get user balance summary
     */
    public function getBalance(int $userId): array
    {
        $wallet = $this->getWallet($userId);
        return [
            'balance_usc' => (int)$wallet->balance_usc,
            'balance_usdt' => round($wallet->balance_usc / 100, 2),
            'balance_inr' => round(($wallet->balance_usc / 100) * 83.5, 2),
            'locked_usc' => (int)$wallet->locked_usc,
            'total_pnl_usc' => (int)$wallet->total_pnl_usc,
            'total_fees_paid_usc' => (int)$wallet->total_fees_paid_usc,
            'hwm_balance_usc' => (int)$wallet->hwm_balance_usc,
        ];
    }
}
