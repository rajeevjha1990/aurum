@extends('app.layouts.authenticated')
@section('title', 'Trader Leaderboard')
@section('page-title', 'Trader Leaderboard')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>🏆 Trader Leaderboard</h1>
  <p style="color: var(--text-secondary);">Rankings · Top performers · Family competition</p>
</div>

{{-- Filters --}}
<div class="card" style="margin-bottom: 24px;">
  <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">Period</label>
      <select name="period" class="form-input">
        <option value="today" {{ $period === 'today' ? 'selected' : '' }}>Today</option>
        <option value="week" {{ $period === 'week' ? 'selected' : '' }}>This Week</option>
        <option value="month" {{ $period === 'month' ? 'selected' : '' }}>This Month</option>
        <option value="all" {{ $period === 'all' ? 'selected' : '' }}>All Time</option>
      </select>
    </div>
    <div>
      <label class="form-label">Rank By</label>
      <select name="metric" class="form-input">
        <option value="pnl" {{ $metric === 'pnl' ? 'selected' : '' }}>Total P&L</option>
        <option value="win_rate" {{ $metric === 'win_rate' ? 'selected' : '' }}>Win Rate</option>
        <option value="volume" {{ $metric === 'volume' ? 'selected' : '' }}>Trade Volume</option>
        <option value="trades" {{ $metric === 'trades' ? 'selected' : '' }}>Most Active</option>
        <option value="avg_pnl" {{ $metric === 'avg_pnl' ? 'selected' : '' }}>Avg P&L per Trade</option>
        <option value="best" {{ $metric === 'best' ? 'selected' : '' }}>Best Single Trade</option>
      </select>
    </div>
    <div>
      <label class="form-label">Min Trades</label>
      <input type="number" name="min_trades" class="form-input" min="1" value="{{ $minTrades }}">
    </div>
    <button type="submit" class="form-button" style="padding: 14px 20px;">Update</button>
  </form>
</div>

{{-- Platform Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Active Traders</div>
    <div class="stat-value" style="color: var(--gold);">{{ $platformStats['total_traders'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Trades</div>
    <div class="stat-value">{{ number_format($platformStats['total_trades']) }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total P&L</div>
    <div class="stat-value" style="color: {{ $platformStats['total_pnl'] >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ $platformStats['total_pnl'] >= 0 ? '+' : '' }}{{ number_format($platformStats['total_pnl']) }} USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Volume</div>
    <div class="stat-value">{{ number_format($platformStats['total_volume']) }} USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Platform Fees</div>
    <div class="stat-value" style="color: var(--gold);">{{ number_format($platformStats['platform_fees']) }} USC</div>
  </div>
</div>

{{-- Top 3 Podium --}}
@if($topByCategory['best_pnl']->count() > 0)
<div class="card" style="margin-top: 24px;">
  <h2>🏅 Top Performers ({{ ucfirst($period) }})</h2>
  <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-top: 20px;">
    
    {{-- Best P&L --}}
    <div style="padding: 20px; background: linear-gradient(135deg, var(--bg-card) 0%, rgba(212,160,67,0.1) 100%); border: 1px solid var(--gold); border-radius: 8px;">
      <h3 style="color: var(--gold);">💰 Best P&L</h3>
      <div style="margin-top: 12px;">
        @foreach($topByCategory['best_pnl'] as $i => $r)
        <div style="display: flex; align-items: center; gap: 12px; padding: 8px 0; {{ $i < 2 ? 'border-bottom: 1px solid var(--border);' : '' }}">
          <div style="font-size: 18px; font-weight: 700; color: {{ $i === 0 ? 'var(--gold)' : 'var(--text-secondary)' }};">
            {{ $i === 0 ? '🥇' : ($i === 1 ? '🥈' : '🥉') }}
          </div>
          <div style="flex: 1;">
            <div style="font-weight: 500;">{{ $r->name }}</div>
            <small style="color: var(--text-muted);">{{ $r->total_trades }} trades</small>
          </div>
          <div style="text-align: right;">
            <div style="color: {{ $r->total_pnl_usc >= 0 ? 'var(--success)' : 'var(--error)' }}; font-weight: 500;">
              {{ $r->total_pnl_usc >= 0 ? '+' : '' }}{{ number_format($r->total_pnl_usc) }}
            </div>
            <small style="color: var(--text-muted);">USC</small>
          </div>
        </div>
        @endforeach
      </div>
    </div>
    
    {{-- Best Win Rate --}}
    <div style="padding: 20px; background: linear-gradient(135deg, var(--bg-card) 0%, rgba(16,185,129,0.1) 100%); border: 1px solid var(--success); border-radius: 8px;">
      <h3 style="color: var(--success);">🎯 Best Win Rate</h3>
      <p style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">Min 5 trades</p>
      <div style="margin-top: 12px;">
        @if($topByCategory['best_winrate']->count() > 0)
          @foreach($topByCategory['best_winrate'] as $i => $r)
          <div style="display: flex; align-items: center; gap: 12px; padding: 8px 0; {{ $i < 2 ? 'border-bottom: 1px solid var(--border);' : '' }}">
            <div style="font-size: 18px;">{{ $i === 0 ? '🥇' : ($i === 1 ? '🥈' : '🥉') }}</div>
            <div style="flex: 1;">
              <div style="font-weight: 500;">{{ $r->name }}</div>
              <small style="color: var(--text-muted);">{{ $r->wins }}W / {{ $r->losses }}L</small>
            </div>
            <div style="color: var(--success); font-weight: 500;">{{ $r->win_rate }}%</div>
          </div>
          @endforeach
        @else
          <p style="color: var(--text-muted); font-size: 12px;">Need 5+ trades for ranking</p>
        @endif
      </div>
    </div>
    
    {{-- Most Active --}}
    <div style="padding: 20px; background: linear-gradient(135deg, var(--bg-card) 0%, rgba(99,102,241,0.1) 100%); border: 1px solid #6366f1; border-radius: 8px;">
      <h3 style="color: #818cf8;">⚡ Most Active</h3>
      <div style="margin-top: 12px;">
        @foreach($topByCategory['most_active'] as $i => $r)
        <div style="display: flex; align-items: center; gap: 12px; padding: 8px 0; {{ $i < 2 ? 'border-bottom: 1px solid var(--border);' : '' }}">
          <div style="font-size: 18px;">{{ $i === 0 ? '🥇' : ($i === 1 ? '🥈' : '🥉') }}</div>
          <div style="flex: 1;">
            <div style="font-weight: 500;">{{ $r->name }}</div>
            <small style="color: var(--text-muted);">Volume: {{ number_format($r->total_volume_usc) }} USC</small>
          </div>
          <div style="text-align: right; font-weight: 500;">{{ $r->total_trades }}</div>
        </div>
        @endforeach
      </div>
    </div>
    
  </div>
</div>
@endif

{{-- Full Rankings Table --}
cd ~/domains/aurumtrade.io/aurum

cat > app/Http/Controllers/Admin/LeaderboardController.php << 'PHPEOF'
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LeaderboardController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->get('period', 'month');
        $metric = $request->get('metric', 'pnl');
        $minTrades = (int)$request->get('min_trades', 1);
        
        // Date range
        $from = match($period) {
            'today' => now()->startOfDay(),
            'week' => now()->startOfWeek(),
            'month' => now()->startOfMonth(),
            'all' => Carbon::parse('2020-01-01'),
            default => now()->subDays(30),
        };
        
        // Build aggregate query
        $rankings = DB::table('aurum_virtual_trades')
            ->join('aurum_users', 'aurum_virtual_trades.aurum_user_id', '=', 'aurum_users.id')
            ->where('aurum_virtual_trades.status', '!=', 'open')
            ->where('aurum_virtual_trades.closed_at', '>=', $from)
            ->whereNull('aurum_users.deleted_at')
            ->select(
                'aurum_users.id',
                'aurum_users.name',
                'aurum_users.email',
                'aurum_users.role',
                'aurum_users.avatar',
                DB::raw('COUNT(aurum_virtual_trades.id) as total_trades'),
                DB::raw('SUM(CASE WHEN aurum_virtual_trades.net_pnl_usc > 0 THEN 1 ELSE 0 END) as wins'),
                DB::raw('SUM(CASE WHEN aurum_virtual_trades.net_pnl_usc < 0 THEN 1 ELSE 0 END) as losses'),
                DB::raw('SUM(aurum_virtual_trades.net_pnl_usc) as total_pnl_usc'),
                DB::raw('SUM(aurum_virtual_trades.margin_locked_usc) as total_volume_usc'),
                DB::raw('SUM(aurum_virtual_trades.fee_usc) as total_fees_usc'),
                DB::raw('AVG(aurum_virtual_trades.net_pnl_usc) as avg_pnl_usc'),
                DB::raw('MAX(aurum_virtual_trades.net_pnl_usc) as best_trade_usc'),
                DB::raw('MIN(aurum_virtual_trades.net_pnl_usc) as worst_trade_usc')
            )
            ->groupBy('aurum_users.id', 'aurum_users.name', 'aurum_users.email', 'aurum_users.role', 'aurum_users.avatar')
            ->having('total_trades', '>=', $minTrades)
            ->get();
        
        // Calculate win rate
        $rankings = $rankings->map(function ($r) {
            $r->win_rate = $r->total_trades > 0 ? round(($r->wins / $r->total_trades) * 100, 1) : 0;
            $r->profit_factor = $r->losses > 0 && $r->total_pnl_usc !== 0 ? 
                round(abs($r->total_pnl_usc > 0 ? $r->total_pnl_usc + abs($r->worst_trade_usc) : 0) / max(abs($r->worst_trade_usc), 1), 2) : 0;
            return $r;
        });
        
        // Sort by metric
        $rankings = $rankings->sortByDesc(function ($r) use ($metric) {
            return match($metric) {
                'pnl' => $r->total_pnl_usc,
                'volume' => $r->total_volume_usc,
                'trades' => $r->total_trades,
                'win_rate' => $r->win_rate,
                'avg_pnl' => $r->avg_pnl_usc,
                'best' => $r->best_trade_usc,
                default => $r->total_pnl_usc,
            };
        })->values();
        
        // Platform stats
        $platformStats = [
            'total_traders' => $rankings->count(),
            'total_pnl' => $rankings->sum('total_pnl_usc'),
            'total_volume' => $rankings->sum('total_volume_usc'),
            'total_trades' => $rankings->sum('total_trades'),
            'platform_fees' => $rankings->sum('total_fees_usc'),
        ];
        
        // Top 3 by category
        $topByCategory = [
            'best_pnl' => $rankings->sortByDesc('total_pnl_usc')->take(3)->values(),
            'best_winrate' => $rankings->where('total_trades', '>=', 5)->sortByDesc('win_rate')->take(3)->values(),
            'most_active' => $rankings->sortByDesc('total_trades')->take(3)->values(),
        ];
        
        return view('app.admin.leaderboard.index', compact(
            'rankings', 'platformStats', 'topByCategory', 'period', 'metric', 'minTrades'
        ));
    }
}
PHPEOF

# Add route
LAST_LINE=$(grep -n "app.admin.analytics" routes/app.php | head -1 | cut -d: -f1)

sed -i "${LAST_LINE}a\\
\\
            // Trader Leaderboard\\
            Route::get('/leaderboard', [\\\\App\\\\Http\\\\Controllers\\\\Admin\\\\LeaderboardController::class, 'index'])->name('app.admin.leaderboard');" routes/app.php

# Create view
mkdir -p resources/views/app/admin/leaderboard

cat > resources/views/app/admin/leaderboard/index.blade.php << 'BLADEEOF'
@extends('app.layouts.authenticated')
@section('title', 'Trader Leaderboard')
@section('page-title', 'Trader Leaderboard')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>🏆 Trader Leaderboard</h1>
  <p style="color: var(--text-secondary);">Rankings · Top performers · Family competition</p>
</div>

{{-- Filters --}}
<div class="card" style="margin-bottom: 24px;">
  <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">Period</label>
      <select name="period" class="form-input">
        <option value="today" {{ $period === 'today' ? 'selected' : '' }}>Today</option>
        <option value="week" {{ $period === 'week' ? 'selected' : '' }}>This Week</option>
        <option value="month" {{ $period === 'month' ? 'selected' : '' }}>This Month</option>
        <option value="all" {{ $period === 'all' ? 'selected' : '' }}>All Time</option>
      </select>
    </div>
    <div>
      <label class="form-label">Rank By</label>
      <select name="metric" class="form-input">
        <option value="pnl" {{ $metric === 'pnl' ? 'selected' : '' }}>Total P&L</option>
        <option value="win_rate" {{ $metric === 'win_rate' ? 'selected' : '' }}>Win Rate</option>
        <option value="volume" {{ $metric === 'volume' ? 'selected' : '' }}>Trade Volume</option>
        <option value="trades" {{ $metric === 'trades' ? 'selected' : '' }}>Most Active</option>
        <option value="avg_pnl" {{ $metric === 'avg_pnl' ? 'selected' : '' }}>Avg P&L per Trade</option>
        <option value="best" {{ $metric === 'best' ? 'selected' : '' }}>Best Single Trade</option>
      </select>
    </div>
    <div>
      <label class="form-label">Min Trades</label>
      <input type="number" name="min_trades" class="form-input" min="1" value="{{ $minTrades }}">
    </div>
    <button type="submit" class="form-button" style="padding: 14px 20px;">Update</button>
  </form>
</div>

{{-- Platform Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Active Traders</div>
    <div class="stat-value" style="color: var(--gold);">{{ $platformStats['total_traders'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Trades</div>
    <div class="stat-value">{{ number_format($platformStats['total_trades']) }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total P&L</div>
    <div class="stat-value" style="color: {{ $platformStats['total_pnl'] >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ $platformStats['total_pnl'] >= 0 ? '+' : '' }}{{ number_format($platformStats['total_pnl']) }} USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Volume</div>
    <div class="stat-value">{{ number_format($platformStats['total_volume']) }} USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Platform Fees</div>
    <div class="stat-value" style="color: var(--gold);">{{ number_format($platformStats['platform_fees']) }} USC</div>
  </div>
</div>

{{-- Top 3 Podium --}}
@if($topByCategory['best_pnl']->count() > 0)
<div class="card" style="margin-top: 24px;">
  <h2>🏅 Top Performers ({{ ucfirst($period) }})</h2>
  <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-top: 20px;">
    
    {{-- Best P&L --}}
    <div style="padding: 20px; background: linear-gradient(135deg, var(--bg-card) 0%, rgba(212,160,67,0.1) 100%); border: 1px solid var(--gold); border-radius: 8px;">
      <h3 style="color: var(--gold);">💰 Best P&L</h3>
      <div style="margin-top: 12px;">
        @foreach($topByCategory['best_pnl'] as $i => $r)
        <div style="display: flex; align-items: center; gap: 12px; padding: 8px 0; {{ $i < 2 ? 'border-bottom: 1px solid var(--border);' : '' }}">
          <div style="font-size: 18px; font-weight: 700; color: {{ $i === 0 ? 'var(--gold)' : 'var(--text-secondary)' }};">
            {{ $i === 0 ? '🥇' : ($i === 1 ? '🥈' : '🥉') }}
          </div>
          <div style="flex: 1;">
            <div style="font-weight: 500;">{{ $r->name }}</div>
            <small style="color: var(--text-muted);">{{ $r->total_trades }} trades</small>
          </div>
          <div style="text-align: right;">
            <div style="color: {{ $r->total_pnl_usc >= 0 ? 'var(--success)' : 'var(--error)' }}; font-weight: 500;">
              {{ $r->total_pnl_usc >= 0 ? '+' : '' }}{{ number_format($r->total_pnl_usc) }}
            </div>
            <small style="color: var(--text-muted);">USC</small>
          </div>
        </div>
        @endforeach
      </div>
    </div>
    
    {{-- Best Win Rate --}}
    <div style="padding: 20px; background: linear-gradient(135deg, var(--bg-card) 0%, rgba(16,185,129,0.1) 100%); border: 1px solid var(--success); border-radius: 8px;">
      <h3 style="color: var(--success);">🎯 Best Win Rate</h3>
      <p style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">Min 5 trades</p>
      <div style="margin-top: 12px;">
        @if($topByCategory['best_winrate']->count() > 0)
          @foreach($topByCategory['best_winrate'] as $i => $r)
          <div style="display: flex; align-items: center; gap: 12px; padding: 8px 0; {{ $i < 2 ? 'border-bottom: 1px solid var(--border);' : '' }}">
            <div style="font-size: 18px;">{{ $i === 0 ? '🥇' : ($i === 1 ? '🥈' : '🥉') }}</div>
            <div style="flex: 1;">
              <div style="font-weight: 500;">{{ $r->name }}</div>
              <small style="color: var(--text-muted);">{{ $r->wins }}W / {{ $r->losses }}L</small>
            </div>
            <div style="color: var(--success); font-weight: 500;">{{ $r->win_rate }}%</div>
          </div>
          @endforeach
        @else
          <p style="color: var(--text-muted); font-size: 12px;">Need 5+ trades for ranking</p>
        @endif
      </div>
    </div>
    
    {{-- Most Active --}}
    <div style="padding: 20px; background: linear-gradient(135deg, var(--bg-card) 0%, rgba(99,102,241,0.1) 100%); border: 1px solid #6366f1; border-radius: 8px;">
      <h3 style="color: #818cf8;">⚡ Most Active</h3>
      <div style="margin-top: 12px;">
        @foreach($topByCategory['most_active'] as $i => $r)
        <div style="display: flex; align-items: center; gap: 12px; padding: 8px 0; {{ $i < 2 ? 'border-bottom: 1px solid var(--border);' : '' }}">
          <div style="font-size: 18px;">{{ $i === 0 ? '🥇' : ($i === 1 ? '🥈' : '🥉') }}</div>
          <div style="flex: 1;">
            <div style="font-weight: 500;">{{ $r->name }}</div>
            <small style="color: var(--text-muted);">Volume: {{ number_format($r->total_volume_usc) }} USC</small>
          </div>
          <div style="text-align: right; font-weight: 500;">{{ $r->total_trades }}</div>
        </div>
        @endforeach
      </div>
    </div>
    
  </div>
</div>
@endif

{{-- Full Rankings Table --}}
<div class="card" style="margin-top: 24px;">
  <h2>Full Rankings ({{ $rankings->count() }})</h2>
  
  @if($rankings->count() === 0)
    <div style="text-align: center; padding: 60px 20px; color: var(--text-secondary);">
      <div style="font-size: 64px; opacity: 0.3;">📊</div>
      <p style="margin-top: 16px;">No trades in selected period</p>
      <p style="font-size: 12px; margin-top: 8px;">Leaderboard will populate as users trade</p>
    </div>
  @else
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 10px; text-align: center; width: 60px;">Rank</th>
          <th style="padding: 10px; text-align: left;">Trader</th>
          <th style="padding: 10px; text-align: center;">Role</th>
          <th style="padding: 10px; text-align: center;">Trades</th>
          <th style="padding: 10px; text-align: center;">W/L</th>
          <th style="padding: 10px; text-align: center;">Win Rate</th>
          <th style="padding: 10px; text-align: right;">P&L</th>
          <th style="padding: 10px; text-align: right;">Avg/Trade</th>
          <th style="padding: 10px; text-align: right;">Best Trade</th>
          <th style="padding: 10px; text-align: right;">Volume</th>
        </tr>
      </thead>
      <tbody>
        @foreach($rankings as $i => $r)
        @php
          $rank = $i + 1;
          $rankIcon = $rank === 1 ? '🥇' : ($rank === 2 ? '🥈' : ($rank === 3 ? '🥉' : '#' . $rank));
        @endphp
        <tr style="border-bottom: 1px solid var(--border); {{ $rank <= 3 ? 'background: rgba(212,160,67,0.03);' : '' }}">
          <td style="padding: 10px; text-align: center; font-size: 16px; font-weight: 700; color: {{ $rank === 1 ? 'var(--gold)' : 'var(--text)' }};">{{ $rankIcon }}</td>
          <td style="padding: 10px;">
            <div style="display: flex; align-items: center; gap: 10px;">
              <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--gold-soft); border: 1px solid var(--gold-border); display: flex; align-items: center; justify-content: center; color: var(--gold); font-weight: 500;">
                {{ strtoupper(substr($r->name, 0, 1)) }}
              </div>
              <div>
                <div style="font-weight: 500;">{{ $r->name }}</div>
                <small style="color: var(--text-muted); font-size: 10px;">{{ $r->email }}</small>
              </div>
            </div>
          </td>
          <td style="padding: 10px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 4px; background: {{ $r->role === 'agent' ? 'rgba(212,160,67,0.15)' : 'rgba(107,114,128,0.15)' }}; color: {{ $r->role === 'agent' ? 'var(--gold)' : 'var(--text-secondary)' }}; font-size: 10px;">
              {{ strtoupper($r->role) }}
            </span>
          </td>
          <td style="padding: 10px; text-align: center;">{{ $r->total_trades }}</td>
          <td style="padding: 10px; text-align: center; font-size: 11px;">
            <span style="color: var(--success);">{{ $r->wins }}</span> / 
            <span style="color: var(--error);">{{ $r->losses }}</span>
          </td>
          <td style="padding: 10px; text-align: center;">
            <div style="display: inline-block; padding: 2px 8px; border-radius: 50px; background: {{ $r->win_rate >= 70 ? 'rgba(16,185,129,0.15)' : ($r->win_rate >= 50 ? 'rgba(245,158,11,0.15)' : 'rgba(239,68,68,0.15)') }}; color: {{ $r->win_rate >= 70 ? 'var(--success)' : ($r->win_rate >= 50 ? 'var(--warning)' : 'var(--error)') }}; font-weight: 500;">
              {{ $r->win_rate }}%
            </div>
          </td>
          <td style="padding: 10px; text-align: right; color: {{ $r->total_pnl_usc >= 0 ? 'var(--success)' : 'var(--error)' }}; font-weight: 500;">
            {{ $r->total_pnl_usc >= 0 ? '+' : '' }}{{ number_format($r->total_pnl_usc) }} USC
          </td>
          <td style="padding: 10px; text-align: right; font-size: 11px; color: {{ $r->avg_pnl_usc >= 0 ? 'var(--success)' : 'var(--error)' }};">
            {{ number_format($r->avg_pnl_usc) }}
          </td>
          <td style="padding: 10px; text-align: right; font-size: 11px; color: var(--success);">
            +{{ number_format($r->best_trade_usc) }}
          </td>
          <td style="padding: 10px; text-align: right; font-size: 11px; color: var(--text-secondary);">
            {{ number_format($r->total_volume_usc) }}
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endsection
