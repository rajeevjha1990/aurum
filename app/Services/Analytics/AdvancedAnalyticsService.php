<?php

namespace App\Services\Analytics;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdvancedAnalyticsService
{
    public function getTimeHeatmap(?int $userId = null): array
    {
        $query = DB::table('aurum_virtual_trades')
            ->where('status', '!=', 'open')
            ->whereNotNull('closed_at');
        
        if ($userId) $query->where('aurum_user_id', $userId);
        
        $trades = $query->get();
        
        $matrix = [];
        for ($d = 0; $d < 7; $d++) {
            for ($h = 0; $h < 24; $h++) {
                $matrix[$d][$h] = [
                    'wins' => 0,
                    'losses' => 0,
                    'total' => 0,
                    'win_rate' => 0,
                    'avg_pnl' => 0,
                    'total_pnl' => 0,
                ];
            }
        }
        
        foreach ($trades as $t) {
            $opened = Carbon::parse($t->opened_at);
            $day = $opened->dayOfWeek;
            $hour = $opened->hour;
            
            $matrix[$day][$hour]['total']++;
            if ($t->net_pnl_usc > 0) $matrix[$day][$hour]['wins']++;
            else $matrix[$day][$hour]['losses']++;
            $matrix[$day][$hour]['total_pnl'] += $t->net_pnl_usc;
        }
        
        for ($d = 0; $d < 7; $d++) {
            for ($h = 0; $h < 24; $h++) {
                $cell = &$matrix[$d][$h];
                if ($cell['total'] > 0) {
                    $cell['win_rate'] = round(($cell['wins'] / $cell['total']) * 100, 1);
                    $cell['avg_pnl'] = round($cell['total_pnl'] / $cell['total']);
                }
            }
        }
        
        return [
            'matrix' => $matrix,
            'days' => ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
            'total_trades' => $trades->count(),
            'date_range' => [
                'from' => $trades->min('opened_at'),
                'to' => $trades->max('opened_at'),
            ],
        ];
    }
    
    public function getRiskMetrics(?int $userId = null, int $days = 90): array
    {
        $query = DB::table('aurum_virtual_trades')
            ->where('status', '!=', 'open')
            ->where('closed_at', '>=', now()->subDays($days));
        
        if ($userId) $query->where('aurum_user_id', $userId);
        
        $trades = $query->orderBy('closed_at', 'asc')->get();
        
        if ($trades->count() < 5) {
            return [
                'insufficient_data' => true,
                'trade_count' => $trades->count(),
                'min_required' => 5,
            ];
        }
        
        $returns = $trades->pluck('net_pnl_usc')->toArray();
        $wins = array_filter($returns, fn($r) => $r > 0);
        $losses = array_filter($returns, fn($r) => $r < 0);
        
        $totalPnl = array_sum($returns);
        $avgReturn = $totalPnl / count($returns);
        $totalWin = array_sum($wins);
        $totalLoss = abs(array_sum($losses));
        
        $stdDev = $this->stdDeviation($returns);
        $sharpe = $stdDev > 0 ? round(($avgReturn / $stdDev) * sqrt(252), 3) : 0;
        
        $downsideReturns = array_filter($returns, fn($r) => $r < 0);
        $downsideStdDev = count($downsideReturns) > 0 ? $this->stdDeviation($downsideReturns) : 0;
        $sortino = $downsideStdDev > 0 ? round(($avgReturn / $downsideStdDev) * sqrt(252), 3) : 0;
        
        $profitFactor = $totalLoss > 0 ? round($totalWin / $totalLoss, 2) : 0;
        $expectancy = round($avgReturn, 0);
        $winRate = round((count($wins) / count($returns)) * 100, 2);
        $avgWin = count($wins) > 0 ? round($totalWin / count($wins)) : 0;
        $avgLoss = count($losses) > 0 ? round($totalLoss / count($losses)) : 0;
        $rrRatio = $avgLoss > 0 ? round($avgWin / $avgLoss, 2) : 0;
        
        $dd = $this->calculateDrawdown($trades);
        $calmar = $dd['max_drawdown_usc'] != 0 ? round(($totalPnl / abs($dd['max_drawdown_usc'])) * (252 / $days), 3) : 0;
        
        return [
            'insufficient_data' => false,
            'trade_count' => count($returns),
            'period_days' => $days,
            'total_pnl_usc' => $totalPnl,
            'avg_return_usc' => round($avgReturn),
            'win_rate' => $winRate,
            'profit_factor' => $profitFactor,
            'expectancy_usc' => $expectancy,
            'avg_win_usc' => $avgWin,
            'avg_loss_usc' => $avgLoss,
            'risk_reward_ratio' => $rrRatio,
            'sharpe_ratio' => $sharpe,
            'sortino_ratio' => $sortino,
            'calmar_ratio' => $calmar,
            'std_deviation' => round($stdDev, 2),
            'downside_deviation' => round($downsideStdDev, 2),
        ];
    }
    
    public function getDrawdownAnalysis(?int $userId = null, int $days = 90): array
    {
        $query = DB::table('aurum_virtual_trades')
            ->where('status', '!=', 'open')
            ->where('closed_at', '>=', now()->subDays($days));
        
        if ($userId) $query->where('aurum_user_id', $userId);
        
        $trades = $query->orderBy('closed_at', 'asc')->get();
        
        if ($trades->count() < 3) {
            return ['insufficient_data' => true, 'trade_count' => $trades->count()];
        }
        
        return $this->calculateDrawdown($trades);
    }
    
    private function calculateDrawdown($trades): array
    {
        $cumulative = 0;
        $peak = 0;
        $maxDrawdown = 0;
        $currentDrawdown = 0;
        $drawdownStart = null;
        $maxDrawdownStart = null;
        $maxDrawdownEnd = null;
        $underwaterCurve = [];
        $currentlyUnderwater = false;
        $longestUnderwaterDays = 0;
        $currentUnderwaterStart = null;
        
        foreach ($trades as $t) {
            $cumulative += $t->net_pnl_usc;
            
            if ($cumulative > $peak) {
                $peak = $cumulative;
                if ($currentlyUnderwater && $currentUnderwaterStart) {
                    $days = Carbon::parse($t->closed_at)->diffInDays($currentUnderwaterStart);
                    if ($days > $longestUnderwaterDays) $longestUnderwaterDays = $days;
                }
                $currentlyUnderwater = false;
                $drawdownStart = null;
            }
            
            $drawdown = $cumulative - $peak;
            
            if ($drawdown < 0) {
                if (!$currentlyUnderwater) {
                    $currentlyUnderwater = true;
                    $currentUnderwaterStart = Carbon::parse($t->closed_at);
                    $drawdownStart = $t->closed_at;
                }
                
                if ($drawdown < $maxDrawdown) {
                    $maxDrawdown = $drawdown;
                    $maxDrawdownStart = $drawdownStart;
                    $maxDrawdownEnd = $t->closed_at;
                }
            }
            
            $underwaterCurve[] = [
                'date' => $t->closed_at,
                'cumulative_pnl' => $cumulative,
                'peak' => $peak,
                'drawdown' => $drawdown,
                'drawdown_pct' => $peak > 0 ? round(($drawdown / $peak) * 100, 2) : 0,
            ];
        }
        
        $currentDrawdown = $cumulative - $peak;
        $maxDrawdownPct = $peak > 0 ? round(($maxDrawdown / $peak) * 100, 2) : 0;
        $currentDrawdownPct = $peak > 0 ? round(($currentDrawdown / $peak) * 100, 2) : 0;
        
        return [
            'insufficient_data' => false,
            'peak_usc' => $peak,
            'current_pnl_usc' => $cumulative,
            'max_drawdown_usc' => $maxDrawdown,
            'max_drawdown_pct' => $maxDrawdownPct,
            'current_drawdown_usc' => $currentDrawdown,
            'current_drawdown_pct' => $currentDrawdownPct,
            'max_drawdown_start' => $maxDrawdownStart,
            'max_drawdown_end' => $maxDrawdownEnd,
            'longest_underwater_days' => $longestUnderwaterDays,
            'currently_underwater' => $currentlyUnderwater,
            'underwater_curve' => $underwaterCurve,
            'trade_count' => count($underwaterCurve),
        ];
    }
    
    private function stdDeviation(array $values): float
    {
        $n = count($values);
        if ($n < 2) return 0;
        
        $mean = array_sum($values) / $n;
        $sumSquares = 0;
        foreach ($values as $v) {
            $sumSquares += pow($v - $mean, 2);
        }
        
        return sqrt($sumSquares / ($n - 1));
    }
}
