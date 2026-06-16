<?php

namespace App\Services\Trading;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class TDSCalculator
{
    const TDS_PERCENT = 5.0;
    const TDS_THRESHOLD_USC = 1000000; // 10,000 USDT threshold (~₹8.35 lakh)
    
    /**
     * Calculate TDS for withdrawal
     */
    public function calculateForWithdrawal(int $userId, int $withdrawalAmountUsc, ?string $panNumber = null): array
    {
        $tdsPercent = self::TDS_PERCENT;
        
        // No PAN = higher TDS (20% per Indian tax law)
        if (!$panNumber) {
            $tdsPercent = 20.0;
        }
        
        $tdsAmountUsc = (int)round($withdrawalAmountUsc * $tdsPercent / 100);
        $netAmountUsc = $withdrawalAmountUsc - $tdsAmountUsc;
        
        return [
            'base_amount_usc' => $withdrawalAmountUsc,
            'base_amount_usdt' => round($withdrawalAmountUsc / 100, 2),
            'tds_percent' => $tdsPercent,
            'tds_amount_usc' => $tdsAmountUsc,
            'tds_amount_usdt' => round($tdsAmountUsc / 100, 2),
            'net_amount_usc' => $netAmountUsc,
            'net_amount_usdt' => round($netAmountUsc / 100, 2),
            'has_pan' => !empty($panNumber),
        ];
    }
    
    /**
     * Record TDS calculation
     */
    public function recordTDS(int $userId, int $withdrawalId, int $amountUsc, ?string $panNumber = null): array
    {
        $calc = $this->calculateForWithdrawal($userId, $amountUsc, $panNumber);
        
        $now = Carbon::now();
        $financialYear = $this->getFinancialYear($now);
        $quarter = $this->getQuarter($now);
        
        $reference = 'TDS' . strtoupper(Str::random(10));
        
        $id = DB::table('aurum_tds_calculations')->insertGetId([
            'reference' => $reference,
            'aurum_user_id' => $userId,
            'withdrawal_id' => $withdrawalId,
            'base_amount_usc' => $calc['base_amount_usc'],
            'tds_percent' => $calc['tds_percent'],
            'tds_amount_usc' => $calc['tds_amount_usc'],
            'net_amount_usc' => $calc['net_amount_usc'],
            'pan_number' => $panNumber,
            'financial_year' => $financialYear,
            'quarter' => $quarter,
            'status' => 'calculated',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        return array_merge($calc, [
            'tds_id' => $id,
            'reference' => $reference,
            'financial_year' => $financialYear,
            'quarter' => $quarter,
        ]);
    }
    
    /**
     * Mark TDS as deducted
     */
    public function markDeducted(int $tdsId): bool
    {
        return DB::table('aurum_tds_calculations')
            ->where('id', $tdsId)
            ->update([
                'status' => 'deducted',
                'deducted_at' => now(),
                'updated_at' => now(),
            ]) > 0;
    }
    
    /**
     * Mark TDS as paid to government with challan
     */
    public function markPaid(int $tdsId, string $challanNumber, ?string $notes = null): bool
    {
        return DB::table('aurum_tds_calculations')
            ->where('id', $tdsId)
            ->update([
                'status' => 'paid_to_govt',
                'paid_at' => now(),
                'challan_number' => $challanNumber,
                'notes' => $notes,
                'updated_at' => now(),
            ]) > 0;
    }
    
    /**
     * Get current financial year (Apr 1 - Mar 31)
     */
    public function getFinancialYear(Carbon $date): string
    {
        $year = $date->year;
        if ($date->month >= 4) {
            return $year . '-' . substr($year + 1, -2);
        }
        return ($year - 1) . '-' . substr($year, -2);
    }
    
    /**
     * Get quarter (Q1: Apr-Jun, Q2: Jul-Sep, Q3: Oct-Dec, Q4: Jan-Mar)
     */
    public function getQuarter(Carbon $date): string
    {
        $month = $date->month;
        if ($month >= 4 && $month <= 6) return 'Q1';
        if ($month >= 7 && $month <= 9) return 'Q2';
        if ($month >= 10 && $month <= 12) return 'Q3';
        return 'Q4';
    }
    
    /**
     * Get overall TDS stats
     */
    public function getStats(): array
    {
        return [
            'total_records' => DB::table('aurum_tds_calculations')->count(),
            'total_base_amount' => DB::table('aurum_tds_calculations')->sum('base_amount_usc'),
            'total_tds_collected' => DB::table('aurum_tds_calculations')->sum('tds_amount_usc'),
            'total_net_paid' => DB::table('aurum_tds_calculations')->sum('net_amount_usc'),
            'calculated' => DB::table('aurum_tds_calculations')->where('status', 'calculated')->count(),
            'deducted' => DB::table('aurum_tds_calculations')->where('status', 'deducted')->count(),
            'paid_to_govt' => DB::table('aurum_tds_calculations')->where('status', 'paid_to_govt')->count(),
            'pending_govt_payment' => DB::table('aurum_tds_calculations')
                ->whereIn('status', ['calculated', 'deducted'])
                ->sum('tds_amount_usc'),
        ];
    }
    
    /**
     * Get quarterly TDS summary
     */
    public function getQuarterlySummary(): array
    {
        return DB::table('aurum_tds_calculations')
            ->select(
                'financial_year',
                'quarter',
                DB::raw('COUNT(*) as record_count'),
                DB::raw('SUM(base_amount_usc) as total_base'),
                DB::raw('SUM(tds_amount_usc) as total_tds'),
                DB::raw('SUM(net_amount_usc) as total_net')
            )
            ->groupBy('financial_year', 'quarter')
            ->orderBy('financial_year', 'desc')
            ->orderBy('quarter', 'desc')
            ->get()
            ->toArray();
    }
    
    /**
     * Get TDS records for user
     */
    public function getUserTDS(int $userId): array
    {
        return DB::table('aurum_tds_calculations')
            ->where('aurum_user_id', $userId)
            ->orderBy('id', 'desc')
            ->get()
            ->toArray();
    }
}
