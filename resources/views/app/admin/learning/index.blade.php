@extends('app.layouts.authenticated')
@section('title', 'Pattern Learning')
@section('page-title', 'Adaptive Pattern Learning')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>Pattern Learning System</h1>
  <p style="color: var(--text-secondary);">System learns from trade outcomes · adjust pattern weights for better signals</p>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Patterns</div>
    <div class="stat-value">{{ $stats['total_patterns'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Active</div>
    <div class="stat-value" style="color: var(--success);">{{ $stats['active_patterns'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">With Data</div>
    <div class="stat-value" style="color: var(--gold);">{{ $stats['patterns_with_data'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Contexts Captured</div>
    <div class="stat-value">{{ $stats['total_contexts'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Wins Recorded</div>
    <div class="stat-value" style="color: var(--success);">{{ $stats['wins_captured'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Losses Recorded</div>
    <div class="stat-value" style="color: var(--error);">{{ $stats['losses_captured'] }}</div>
  </div>
</div>

{{-- Pattern Performance Heatmap --}}
<div class="card" style="margin-top: 24px;">
  <h2>Pattern Performance ({{ count($performance) }})</h2>
  <p style="color: var(--text-secondary); font-size: 12px;">Win-rate based on actual trade outcomes · adjust weights below to influence future signals</p>
  
  @if(count($performance) === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">🧠</div>
      <p style="margin-top: 12px;">No performance data yet</p>
      <p style="font-size: 12px; margin-top: 4px;">Data accumulates as trades close</p>
    </div>
  @else
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">Pattern</th>
          <th style="padding: 8px; text-align: center;">Direction</th>
          <th style="padding: 8px; text-align: center;">Signals</th>
          <th style="padding: 8px; text-align: center;">Wins</th>
          <th style="padding: 8px; text-align: center;">Losses</th>
          <th style="padding: 8px; text-align: center;">Win Rate</th>
          <th style="padding: 8px; text-align: right;">Total P&L</th>
          <th style="padding: 8px; text-align: center;">Weight</th>
          <th style="padding: 8px; text-align: center;">Status</th>
        </tr>
      </thead>
      <tbody>
        @foreach($performance as $p)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 8px;">{{ $p->pattern_name }}<br><small style="color: var(--text-muted);">{{ $p->pattern_key }}</small></td>
          <td style="padding: 8px; text-align: center; color: {{ $p->direction === 'buy' ? 'var(--success)' : 'var(--error)' }};">{{ strtoupper($p->direction) }}</td>
          <td style="padding: 8px; text-align: center;">{{ $p->total_signals }}</td>
          <td style="padding: 8px; text-align: center; color: var(--success);">{{ $p->total_wins }}</td>
          <td style="padding: 8px; text-align: center; color: var(--error);">{{ $p->total_losses }}</td>
          <td style="padding: 8px; text-align: center;">
            <div style="display: inline-block; padding: 4px 12px; border-radius: 50px; background: {{ $p->win_rate >= 70 ? 'rgba(16,185,129,0.2)' : ($p->win_rate >= 50 ? 'rgba(245,158,11,0.2)' : 'rgba(239,68,68,0.2)') }}; color: {{ $p->win_rate >= 70 ? 'var(--success)' : ($p->win_rate >= 50 ? 'var(--warning)' : 'var(--error)') }}; font-weight: 500;">
              {{ $p->win_rate }}%
            </div>
          </td>
          <td style="padding: 8px; text-align: right; color: {{ $p->total_pnl_usc >= 0 ? 'var(--success)' : 'var(--error)' }};">
            {{ $p->total_pnl_usc >= 0 ? '+' : '' }}{{ number_format($p->total_pnl_usc) }} USC
          </td>
          <td style="padding: 8px; text-align: center; font-weight: 500; color: var(--gold);">{{ $p->weight }}</td>
          <td style="padding: 8px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $p->is_active ? 'rgba(16,185,129,0.15)' : 'rgba(107,114,128,0.15)' }}; color: {{ $p->is_active ? 'var(--success)' : 'var(--text-muted)' }};">
              {{ $p->is_active ? 'ACTIVE' : 'DISABLED' }}
            </span>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>

{{-- Manual Adaptation (Phase C) --}}
<div class="card" style="margin-top: 24px;">
  <h2>Pattern Configuration</h2>
  <p style="color: var(--text-secondary); font-size: 12px;">Adjust weights (0.0-2.0) and enable/disable patterns · changes affect future signal generation</p>
  
  <div style="margin-top: 16px;">
    @foreach($patterns as $p)
    <div style="padding: 16px; background: var(--bg); border-radius: 8px; margin-bottom: 12px; border: 1px solid {{ $p->is_active ? 'var(--gold-border)' : 'var(--border)' }};">
      <div style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 16px; align-items: center;">
        <div>
          <strong>{{ $p->pattern_name }}</strong>
          <code style="font-size: 11px; color: var(--text-muted); display: block; margin-top: 4px;">{{ $p->pattern_key }}</code>
          <p style="font-size: 11px; color: var(--text-secondary); margin-top: 4px;">{{ $p->description }}</p>
        </div>
        <form method="POST" action="{{ route('app.admin.learning.update', $p->id) }}" id="form-{{ $p->id }}" style="display: contents;">
          @csrf
          <div>
            <label style="font-size: 11px; color: var(--text-secondary);">Weight (0.0 - 2.0)</label>
            <input type="number" name="weight" class="form-input" step="0.1" min="0" max="2" value="{{ $p->weight }}" style="margin-top: 4px;">
          </div>
          <div>
            <label style="display: flex; align-items: center; gap: 8px; margin-top: 16px;">
              <input type="checkbox" name="is_active" value="1" {{ $p->is_active ? 'checked' : '' }}>
              <span style="font-size: 12px;">Active</span>
            </label>
          </div>
          <button type="submit" class="form-button" style="padding: 10px 16px; width: auto;">Save</button>
        </form>
      </div>
    </div>
    @endforeach
  </div>
</div>

{{-- Recent Trade Contexts --}}
<div class="card" style="margin-top: 24px;">
  <h2>Recent Trade Contexts ({{ count($recentContexts) }})</h2>
  <p style="color: var(--text-secondary); font-size: 12px;">Trade conditions captured for learning</p>
  
  @if(count($recentContexts) === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <p>No contexts captured yet · trades will populate this</p>
    </div>
  @else
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">User</th>
          <th style="padding: 8px; text-align: left;">Trade</th>
          <th style="padding: 8px; text-align: center;">Direction</th>
          <th style="padding: 8px; text-align: center;">Outcome</th>
          <th style="padding: 8px; text-align: right;">P&L</th>
          <th style="padding: 8px; text-align: center;">When</th>
          <th style="padding: 8px; text-align: center;">View</th>
        </tr>
      </thead>
      <tbody>
        @foreach($recentContexts as $c)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 8px;">{{ $c->user_name }}</td>
          <td style="padding: 8px; font-family: monospace; font-size: 10px;">{{ $c->trade_ref ?? '-' }}</td>
          <td style="padding: 8px; text-align: center; color: {{ $c->trade_type === 'buy' ? 'var(--success)' : 'var(--error)' }};">{{ strtoupper($c->trade_type ?? '-') }}</td>
          <td style="padding: 8px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $c->trade_outcome === 'win' ? 'rgba(16,185,129,0.15)' : ($c->trade_outcome === 'loss' ? 'rgba(239,68,68,0.15)' : 'rgba(212,160,67,0.15)') }}; color: {{ $c->trade_outcome === 'win' ? 'var(--success)' : ($c->trade_outcome === 'loss' ? 'var(--error)' : 'var(--gold)') }};">
              {{ strtoupper($c->trade_outcome ?? 'pending') }}
            </span>
          </td>
          <td style="padding: 8px; text-align: right; color: {{ ($c->trade_pnl_usc ?? 0) >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ number_format($c->trade_pnl_usc ?? 0) }} USC</td>
          <td style="padding: 8px; text-align: center; font-size: 11px; color: var(--text-secondary);">{{ \Carbon\Carbon::parse($c->created_at)->diffForHumans() }}</td>
          <td style="padding: 8px; text-align: center;">
            <a href="{{ route('app.admin.learning.context', $c->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 3px 10px; border-radius: 4px; text-decoration: none; font-size: 10px;">View</a>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endsection
