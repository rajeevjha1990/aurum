@extends('app.layouts.authenticated')
@section('title', 'Support Tickets · Aurum Admin')
@section('page-title', 'Support Tickets')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>Support Tickets</h1>
  <p style="color: var(--text-secondary);">Manage user support requests</p>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total</div>
    <div class="stat-value">{{ $stats['total'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Open</div>
    <div class="stat-value" style="color: var(--gold);">{{ $stats['open'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">In Progress</div>
    <div class="stat-value" style="color: var(--warning);">{{ $stats['in_progress'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Awaiting User</div>
    <div class="stat-value">{{ $stats['awaiting_user'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">🔥 Urgent Open</div>
    <div class="stat-value" style="color: var(--error);">{{ $stats['urgent_open'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Resolved Today</div>
    <div class="stat-value" style="color: var(--success);">{{ $stats['resolved_today'] }}</div>
  </div>
</div>

<div class="card" style="margin-top: 24px;">
  <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">Status</label>
      <select name="status" class="form-input">
        <option value="">All</option>
        @foreach(['open', 'in_progress', 'awaiting_user', 'resolved', 'closed'] as $s)
        <option value="{{ $s }}" {{ ($filters['status'] ?? '') === $s ? 'selected' : '' }}>{{ strtoupper(str_replace('_', ' ', $s)) }}</option>
        @endforeach
      </select>
    </div>
    <div>
      <label class="form-label">Priority</label>
      <select name="priority" class="form-input">
        <option value="">All</option>
        @foreach(['low', 'medium', 'high', 'urgent'] as $p)
        <option value="{{ $p }}" {{ ($filters['priority'] ?? '') === $p ? 'selected' : '' }}>{{ strtoupper($p) }}</option>
        @endforeach
      </select>
    </div>
    <div>
      <label class="form-label">Category</label>
      <select name="category" class="form-input">
        <option value="">All</option>
        @foreach(['kyc', 'wallet', 'trade', 'p2p', 'deposit', 'withdrawal', 'technical', 'account', 'compliance', 'other'] as $c)
        <option value="{{ $c }}" {{ ($filters['category'] ?? '') === $c ? 'selected' : '' }}>{{ strtoupper($c) }}</option>
        @endforeach
      </select>
    </div>
    <button type="submit" class="form-button" style="padding: 14px 20px;">Filter</button>
  </form>
</div>

<div class="card" style="margin-top: 24px;">
  <h2>Tickets ({{ count($tickets) }})</h2>
  
  @if(count($tickets) === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <p>No tickets matching filter</p>
    </div>
  @else
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">Ref</th>
          <th style="padding: 8px; text-align: left;">User</th>
          <th style="padding: 8px; text-align: left;">Subject</th>
          <th style="padding: 8px; text-align: center;">Category</th>
          <th style="padding: 8px; text-align: center;">Priority</th>
          <th style="padding: 8px; text-align: center;">Status</th>
          <th style="padding: 8px; text-align: right;">Updated</th>
          <th style="padding: 8px; text-align: center;">View</th>
        </tr>
      </thead>
      <tbody>
        @foreach($tickets as $t)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 8px; font-family: monospace; font-size: 10px;">{{ $t->reference }}</td>
          <td style="padding: 8px;">{{ $t->user_name }}</td>
          <td style="padding: 8px;">{{ Str::limit($t->subject, 40) }}</td>
          <td style="padding: 8px; text-align: center; font-size: 10px;">{{ strtoupper($t->category) }}</td>
          <td style="padding: 8px; text-align: center;">
            <span style="padding: 2px 6px; border-radius: 4px; font-size: 9px; background: {{ in_array($t->priority, ['urgent', 'high']) ? 'rgba(239,68,68,0.15)' : 'rgba(245,158,11,0.15)' }}; color: {{ in_array($t->priority, ['urgent', 'high']) ? 'var(--error)' : 'var(--warning)' }};">
              {{ strtoupper($t->priority) }}
            </span>
          </td>
          <td style="padding: 8px; text-align: center;">
            <span style="padding: 2px 6px; border-radius: 4px; font-size: 9px; background: {{ $t->status === 'resolved' ? 'rgba(16,185,129,0.15)' : 'rgba(212,160,67,0.15)' }}; color: {{ $t->status === 'resolved' ? 'var(--success)' : 'var(--gold)' }};">
              {{ strtoupper(str_replace('_', ' ', $t->status)) }}
            </span>
          </td>
          <td style="padding: 8px; text-align: right; font-size: 10px; color: var(--text-secondary);">{{ \Carbon\Carbon::parse($t->updated_at)->diffForHumans() }}</td>
          <td style="padding: 8px; text-align: center;">
            <a href="{{ route('app.admin.support.show', $t->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 3px 10px; border-radius: 4px; text-decoration: none; font-size: 10px;">Open</a>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endsection
