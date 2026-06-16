<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SignalJournalService
{
    /**
     * Log signal generation event
     */
    public static function logGeneration(int $signalId, array $data): int
    {
        return self::log('signal_generated', [
            'signal_id' => $signalId,
            'direction' => $data['direction'] ?? null,
            'price' => $data['entry_price'] ?? null,
            'confidence' => $data['confidence'] ?? null,
            'indicators_snapshot' => $data['indicators'] ?? null,
            'patterns_matched' => $data['patterns'] ?? null,
            'reasoning' => [
                'rsi' => $data['rsi'] ?? null,
                'trend' => $data['trend'] ?? null,
                'ma_cross' => $data['ma_cross'] ?? null,
                'rr_ratio' => $data['rr_ratio'] ?? null,
            ],
            'description' => sprintf('Signal generated · %s · Confidence: %s%% · Patterns: %d',
                strtoupper($data['direction'] ?? 'N/A'),
                $data['confidence'] ?? 0,
                count($data['patterns'] ?? [])
            ),
        ]);
    }
    
    /**
     * Log signal skipped (not generated due to conditions)
     */
    public static function logSkipped(string $reason, array $context = []): int
    {
        return self::log('signal_skipped', [
            'reasoning' => ['skip_reason' => $reason, 'context' => $context],
            'description' => 'Signal skipped: ' . $reason,
        ]);
    }
    
    /**
     * Log signal approval
     */
    public static function logApproval(int $signalId, ?int $adminId, string $note = ''): int
    {
        return self::log('signal_approved', [
            'signal_id' => $signalId,
            'reasoning' => ['admin_id' => $adminId, 'note' => $note],
            'description' => 'Signal #' . $signalId . ' approved by admin',
        ]);
    }
    
    /**
     * Log signal rejection
     */
    public static function logRejection(int $signalId, ?int $adminId, string $reason): int
    {
        return self::log('signal_rejected', [
            'signal_id' => $signalId,
            'reasoning' => ['admin_id' => $adminId, 'reason' => $reason],
            'description' => 'Signal #' . $signalId . ' rejected: ' . $reason,
        ]);
    }
    
    /**
     * Log signal distribution to users
     */
    public static function logDistribution(int $signalId, array $stats): int
    {
        return self::log('signal_distributed', [
            'signal_id' => $signalId,
            'reasoning' => $stats,
            'description' => sprintf('Distributed to %d users · %d orders · %d failed',
                $stats['eligible_users'] ?? 0,
                $stats['orders_created'] ?? 0,
                $stats['orders_failed'] ?? 0
            ),
            'metadata' => $stats,
        ]);
    }
    
    /**
     * Log signal outcome (win/loss after closure)
     */
    public static function logOutcome(int $signalId, string $outcome, int $pnlUsc, ?int $virtualTradeId = null): int
    {
        return self::log('signal_outcome', [
            'signal_id' => $signalId,
            'outcome' => $outcome,
            'pnl_usc' => $pnlUsc,
            'reasoning' => ['virtual_trade_id' => $virtualTradeId],
            'description' => sprintf('Signal #%d → %s · P&L: %s%d USC',
                $signalId,
                strtoupper($outcome),
                $pnlUsc >= 0 ? '+' : '',
                $pnlUsc
            ),
        ]);
    }
    
    /**
     * Log pattern weight change
     */
    public static function logPatternWeightChange(string $patternKey, float $oldWeight, float $newWeight, string $reason): int
    {
        return self::log('pattern_weight_changed', [
            'reasoning' => [
                'pattern' => $patternKey,
                'old_weight' => $oldWeight,
                'new_weight' => $newWeight,
                'reason' => $reason,
            ],
            'description' => sprintf('Pattern "%s" weight: %s → %s (%s)',
                $patternKey, $oldWeight, $newWeight, $reason
            ),
        ]);
    }
    
    /**
     * Log market condition change
     */
    public static function logMarketCondition(string $newCondition, array $data): int
    {
        return self::log('market_condition_change', [
            'reasoning' => array_merge(['condition' => $newCondition], $data),
            'description' => 'Market condition: ' . $newCondition,
        ]);
    }
    
    /**
     * Core log method
     */
    private static function log(string $eventType, array $data): int
    {
        return DB::table('aurum_signal_journal')->insertGetId([
            'reference' => 'JNL' . strtoupper(Str::random(10)),
            'event_type' => $eventType,
            'signal_id' => $data['signal_id'] ?? null,
            'symbol' => $data['symbol'] ?? 'XAUUSDc',
            'direction' => $data['direction'] ?? null,
            'price' => $data['price'] ?? null,
            'confidence' => $data['confidence'] ?? null,
            'indicators_snapshot' => isset($data['indicators_snapshot']) ? json_encode($data['indicators_snapshot']) : null,
            'patterns_matched' => isset($data['patterns_matched']) ? json_encode($data['patterns_matched']) : null,
            'reasoning' => isset($data['reasoning']) ? json_encode($data['reasoning']) : null,
            'description' => $data['description'] ?? null,
            'outcome' => $data['outcome'] ?? null,
            'pnl_usc' => $data['pnl_usc'] ?? null,
            'metadata' => isset($data['metadata']) ? json_encode($data['metadata']) : null,
            'event_time' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
    
    /**
     * Get journal entries with filters
     */
    public static function getEntries(array $filters = [], int $limit = 100): array
    {
        $query = DB::table('aurum_signal_journal')
            ->orderBy('event_time', 'desc');
        
        if (!empty($filters['event_type'])) {
            $query->where('event_type', $filters['event_type']);
        }
        if (!empty($filters['signal_id'])) {
            $query->where('signal_id', $filters['signal_id']);
        }
        if (!empty($filters['outcome'])) {
            $query->where('outcome', $filters['outcome']);
        }
        if (!empty($filters['from'])) {
            $query->where('event_time', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->where('event_time', '<=', $filters['to']);
        }
        
        return $query->limit($limit)->get()->toArray();
    }
    
    /**
     * Stats summary
     */
    public static function getStats(int $hours = 24): array
    {
        $from = now()->subHours($hours);
        
        return [
            'period_hours' => $hours,
            'total_events' => DB::table('aurum_signal_journal')->where('event_time', '>=', $from)->count(),
            'signals_generated' => DB::table('aurum_signal_journal')
                ->where('event_type', 'signal_generated')
                ->where('event_time', '>=', $from)->count(),
            'signals_skipped' => DB::table('aurum_signal_journal')
                ->where('event_type', 'signal_skipped')
                ->where('event_time', '>=', $from)->count(),
            'signals_approved' => DB::table('aurum_signal_journal')
                ->where('event_type', 'signal_approved')
                ->where('event_time', '>=', $from)->count(),
            'signals_rejected' => DB::table('aurum_signal_journal')
                ->where('event_type', 'signal_rejected')
                ->where('event_time', '>=', $from)->count(),
            'signals_distributed' => DB::table('aurum_signal_journal')
                ->where('event_type', 'signal_distributed')
                ->where('event_time', '>=', $from)->count(),
            'wins' => DB::table('aurum_signal_journal')
                ->where('event_type', 'signal_outcome')
                ->where('outcome', 'win')
                ->where('event_time', '>=', $from)->count(),
            'losses' => DB::table('aurum_signal_journal')
                ->where('event_type', 'signal_outcome')
                ->where('outcome', 'loss')
                ->where('event_time', '>=', $from)->count(),
            'pattern_adjustments' => DB::table('aurum_signal_journal')
                ->where('event_type', 'pattern_weight_changed')
                ->where('event_time', '>=', $from)->count(),
        ];
    }
}
