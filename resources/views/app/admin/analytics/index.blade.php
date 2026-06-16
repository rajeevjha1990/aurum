@extends('app.layouts.authenticated')
@section('title', 'Advanced Analytics')
@section('page-title', 'Trading Analytics')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>Advanced Analytics</h1>
  <p style="color: var(--text-secondary);">Pattern heatmap · Risk-adjusted metrics · Drawdown analysis</p>
</div>

{{-- Filters --}}
<div class="card" style="margin-bottom: 24px;">
  <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">User</label>
      <select name="user_id" class="form-input">
        <option value="all" {{ !$userId ? 'selected' : '' }}>All Users (Platform Aggregate)</option>
        @foreach($users as $u)
        <option value="{{ $u->id }}" {{ $userId == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
        @endforeach
      </select>
    </div>
    <div>
      <label class="form-label">Period</label>
      <select name="days" class="form-input">
        <option value="7" {{ $days == 7 ? 'selected' : '' }}>Last 7 days</option>
        <option value="30" {{ $days == 30 ? 'selected' : '' }}>Last 30 days</option>
        <option value="90" {{ $days == 90 ? 'selected' : '' }}>Last 90 days</option>
        <option value="180" {{ $days == 180 ? 'selected' : '' }}>Last 180 days</option>
        <option value="365" {{ $days == 365 ? 'selected' : '' }}>Last 365 days</option>
      </select>
    </div>
    <button type="submit" class="form-button" style="padding: 14px 20px;">Update</button>
  </form>
</div>

{{-- ===== HEATMAP ===== --}}
<div class="card" style="margin-bottom: 24px;">
  <h2>🔥 Time-of-Day Heatmap</h2>
  <p style="color: var(--text-secondary); font-size: 13px;">Win rate by day of week × hour of day · {{ $heatmap['total_trades'] }} trades analyzed</p>
  
  @if($heatmap['total_trades'] === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">📊</div>
      <p style="margin-top: 12px;">No trade data yet · heatmap will populate as trades close</p>
    </div>
  @else
  <div style="overflow-x: auto; margin-top: 20px;">
    <table style="border-collapse: separate; border-spacing: 2px; margin: 0 auto;">
      <thead>
        <tr>
          <th style="padding: 6px; font-size: 11px;">Day/Hour</th>
          @for($h = 0; $h < 24; $h++)
          <th style="padding: 4px; font-size: 10px; color: var(--text-secondary); width: 32px;">{{ str_pad($h, 2, '0', STR_PAD_LEFT) }}</th>
          @endfor
        </tr>
      </thead>
      <tbody>
        @foreach($heatmap['days'] as $dayIdx => $dayName)
        <tr>
          <td style="padding: 6px; font-size: 11px; font-weight: 500; color: var(--gold);">{{ $dayName }}</td>
          @for($h = 0; $h < 24; $h++)
          @php
            $cell = $heatmap['matrix'][$dayIdx][$h];
            $bg = 'var(--bg)';
            $textColor = 'var(--text-muted)';
            if ($cell['total'] > 0) {
                if ($cell['win_rate'] >= 70) { $bg = 'rgba(16,185,129,0.5)'; $textColor = 'white'; }
                elseif ($cell['win_rate'] >= 50) { $bg = 'rgba(16,185,129,0.2)'; $textColor = 'var(--success)'; }
                elseif ($cell['win_rate'] >= 30) { $bg = 'rgba(245,158,11,0.2)'; $textColor = 'var(--warning)'; }
                else { $bg = 'rgba(239,68,68,0.3)'; $textColor = 'white'; }
            }
          @endphp
          <td title="{{ $cell['total'] > 0 ? "$dayName {$h}:00 · {$cell['wins']}W/{$cell['losses']}L · {$cell['win_rate']}% · P&L {$cell['total_pnl']} USC" : 'No trades' }}" style="padding: 8px 4px; background: {{ $bg }}; color: {{ $textColor }}; font-size: 10px; text-align: center; border-radius: 3px; cursor: pointer;">
            {{ $cell['total'] > 0 ? round($cell['win_rate']) : '-' }}
          </td>
          @endfor
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  
  <div style="margin-top: 16px; display: flex; gap: 16px; font-size: 11px; color: var(--text-secondary);">
    <div style="display: flex; align-items: center; gap: 4px;"><div style="width: 16px; height: 16px; background: rgba(16,185,129,0.5);"></div>≥70% win</div>
    <div style="display: flex; align-items: center; gap: 4px;"><div style="width: 16px; height: 16px; background: rgba(16,185,129,0.2);"></div>50-69%</div>
    <div style="display: flex; align-items: center; gap: 4px;"><div style="width: 16px; height: 16px; background: rgba(245,158,11,0.2);"></div>30-49%</div>
    <div style="display: flex; align-items: center; gap: 4px;"><div style="width: 16px; height: 16px; background: rgba(239,68,68,0.3);"></div><30%</div>
    <div style="display: flex; align-items: center; gap: 4px;"><div style="width: 16px; height: 16px; background: var(--bg);"></div>No data</div>
  </div>
  @endif
</div>

{{-- ===== RISK METRICS ===== --}}
<div class="card" style="margin-bottom: 24px;">
  <h2>📊 Risk-Adjusted Returns</h2>
  
  @if($risk['insufficient_data'] ?? false)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <p>Need at least {{ $risk['min_required'] }} closed trades for metrics · currently have {{ $risk['trade_count'] }}</p>
    </div>
  @else
  <div class="stat-grid" style="margin-top: 16px;">
    <div class="stat-card">
      <div class="stat-label">Sharpe Ratio</div>
      <div class="stat-value" style="color: {{ $risk['sharpe_ratio'] >= 1 ? 'var(--success)' : ($risk['sharpe_ratio'] >= 0 ? 'var(--warning)' : 'var(--error)') }};">{{ $risk['sharpe_ratio'] }}</div>
      <div class="stat-extra">{{ $risk['sharpe_ratio'] >= 2 ? 'Excellent' : ($risk['sharpe_ratio'] >= 1 ? 'Good' : ($risk['sharpe_ratio'] >= 0 ? 'Marginal' : 'Poor')) }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Sortino Ratio</div>
      <div class="stat-value" style="color: {{ $risk['sortino_ratio'] >= 1 ? 'var(--success)' : ($risk['sortino_ratio'] >= 0 ? 'var(--warning)' : 'var(--error)') }};">{{ $risk['sortino_ratio'] }}</div>
      <div class="stat-extra">Downside risk</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Calmar Ratio</div>
      <div class="stat-value" style="color: {{ $risk['calmar_ratio'] >= 1 ? 'var(--success)' : 'var(--warning)' }};">{{ $risk['calmar_ratio'] }}</div>
      <div class="stat-extra">Return vs drawdown</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Profit Factor</div>
      <div class="stat-value" style="color: {{ $risk['profit_factor'] >= 1.5 ? 'var(--success)' : ($risk['profit_factor'] >= 1 ? 'var(--warning)' : 'var(--error)') }};">{{ $risk['profit_factor'] }}</div>
      <div class="stat-extra">Wins / Losses ratio</div>
    </div>
  </div>
  
  <div class="stat-grid" style="margin-top: 16px;">
    <div class="stat-card">
      <div class="stat-label">Total Trades</div>
      <div class="stat-value">{{ $risk['trade_count'] }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Win Rate</div>
      <div class="stat-value">{{ $risk['win_rate'] }}%</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Total P&L</div>
      <div class="stat-value" style="color: {{ $risk['total_pnl_usc'] >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ $risk['total_pnl_usc'] >= 0 ? '+' : '' }}{{ number_format($risk['total_pnl_usc']) }} USC</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Expectancy/Trade</div>
      <div class="stat-value" style="color: {{ $risk['expectancy_usc'] >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ number_format($risk['expectancy_usc']) }} USC</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Avg Win</div>
      <div class="stat-value" style="color: var(--success);">{{ number_format($risk['avg_win_usc']) }} USC</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Avg Loss</div>
      <div class="stat-value" style="color: var(--error);">{{ number_format($risk['avg_loss_usc']) }} USC</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Risk:Reward</div>
      <div class="stat-value" style="color: {{ $risk['risk_reward_ratio'] >= 1.5 ? 'var(--success)' : 'var(--warning)' }};">1 : {{ $risk['risk_reward_ratio'] }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Std Deviation</div>
      <div class="stat-value">{{ number_format($risk['std_deviation']) }}</div>
    </div>
  </div>
  @endif
</div>

{{-- ===== DRAWDOWN ===== --}}
<div class="card">
  <h2>📉 Drawdown Analysis</h2>
  
  @if($drawdown['insufficient_data'] ?? false)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <p>Need at least 3 closed trades for drawdown analysis</p>
    </div>
  @else
  <div class="stat-grid" style="margin-top: 16px;">
    <div class="stat-card">
      <div class="stat-label">Peak P&L</div>
      <div class="stat-value" style="color: var(--success);">{{ number_format($drawdown['peak_usc']) }} USC</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Current P&L</div>
      <div class="stat-value" style="color: {{ $drawdown['current_pnl_usc'] >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ $drawdown['current_pnl_usc'] >= 0 ? '+' : '' }}{{ number_format($drawdown['current_pnl_usc']) }} USC</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Max Drawdown</div>
      <div class="stat-value" style="color: var(--error);">{{ number_format($drawdown['max_drawdown_usc']) }} USC</div>
      <div class="stat-extra">{{ $drawdown['max_drawdown_pct'] }}%</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Current Drawdown</div>
      <div class="stat-value" style="color: {{ $drawdown['current_drawdown_usc'] < 0 ? 'var(--warning)' : 'var(--success)' }};">{{ number_format($drawdown['current_drawdown_usc']) }} USC</div>
      <div class="stat-extra">{{ $drawdown['current_drawdown_pct'] }}%</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Longest Underwater</div>
      <div class="stat-value">{{ $drawdown['longest_underwater_days'] }} days</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Status</div>
      <div class="stat-value" style="color: {{ $drawdown['currently_underwater'] ? 'var(--warning)' : 'var(--success)' }};">
        {{ $drawdown['currently_underwater'] ? '🌊 UNDERWATER' : '✓ AT PEAK' }}
      </div>
    </div>
  </div>
  
  @if(count($drawdown['underwater_curve']) > 0)
  <div style="margin-top: 24px;">
    <h3>Underwater Curve</h3>
    <p style="color: var(--text-secondary); font-size: 12px;">Shows drawdown progression over time</p>
    
    <div style="margin-top: 16px; background: var(--bg); padding: 16px; border-radius: 6px;">
      <svg width="100%" height="200" viewBox="0 0 1000 200" preserveAspectRatio="none">
        @php
          $curve = $drawdown['underwater_curve'];
          $maxDd = max(array_map(fn($c) => abs($c['drawdown']), $curve));
          $maxDd = $maxDd > 0 ? $maxDd : 1;
          $points = [];
          foreach ($curve as $i => $point) {
            $x = ($i / max(count($curve) - 1, 1)) * 1000;
            $y = ($point['drawdown'] / -$maxDd) * 180 + 10;
            $points[] = "$x,$y";
          }
          $pathPoints = implode(' L ', $points);
        @endphp
        <path d="M {{ $pathPoints }} L 1000,10 L 0,10 Z" fill="rgba(239,68,68,0.2)" stroke="none"/>
        <path d="M {{ $pathPoints }}" fill="none" stroke="var(--error)" stroke-width="2"/>
        <line x1="0" y1="10" x2="1000" y2="10" stroke="var(--gold)" stroke-width="1" stroke-dasharray="4,4"/>
      </svg>
      <div style="display: flex; justify-content: space-between; margin-top: 8px; font-size: 11px; color: var(--text-secondary);">
        <span>Trade #1</span>
        <span style="color: var(--gold);">─ ─ ─ Peak (0% drawdown)</span>
        <span>Trade #{{ count($curve) }}</span>
      </div>
    </div>
  </div>
  @endif
  @endif
</div>
@endsection
