@extends('app.layouts.authenticated')
@section('title', 'My Tickets')
@section('page-title', 'Support Tickets')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>My Support Tickets</h1>
    <p style="color: var(--text-secondary);">Get help from admin · Track issues</p>
  </div>
  <a href="{{ route('app.user.tickets.create') }}" class="form-button" style="width: auto; padding: 10px 20px;">+ New Ticket</a>
</div>

<div class="card">
  @if(count($tickets) === 0)
    <div style="text-align: center; padding: 40px;">
      <div style="font-size: 48px; opacity: 0.3;">🎫</div>
      <p style="margin-top: 12px; color: var(--text-secondary);">No tickets yet</p>
      <a href="{{ route('app.user.tickets.create') }}" class="form-button" style="width: auto; padding: 10px 24px; display: inline-block; margin-top: 16px;">Create First Ticket</a>
    </div>
  @else
  <div style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 10px; text-align: left;">Reference</th>
          <th style="padding: 10px; text-align: left;">Subject</th>
          <th style="padding: 10px; text-align: center;">Category</th>
          <th style="padding: 10px; text-align: center;">Priority</th>
          <th style="padding: 10px; text-align: center;">Status</th>
          <th style="padding: 10px; text-align: right;">Updated</th>
          <th style="padding: 10px; text-align: center;">View</th>
        </tr>
      </thead>
      <tbody>
        @foreach($tickets as $t)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $t->reference }}</td>
          <td style="padding: 10px;">{{ $t->subject }}</td>
          <td style="padding: 10px; text-align: center;">{{ strtoupper($t->category) }}</td>
          <td style="padding: 10px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ in_array($t->priority, ['urgent', 'high']) ? 'rgba(239,68,68,0.15)' : ($t->priority === 'medium' ? 'rgba(245,158,11,0.15)' : 'rgba(107,114,128,0.15)') }}; color: {{ in_array($t->priority, ['urgent', 'high']) ? 'var(--error)' : ($t->priority === 'medium' ? 'var(--warning)' : 'var(--text-secondary)') }};">
              {{ strtoupper($t->priority) }}
            </span>
          </td>
          <td style="padding: 10px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $t->status === 'resolved' || $t->status === 'closed' ? 'rgba(16,185,129,0.15)' : ($t->status === 'awaiting_user' ? 'rgba(245,158,11,0.15)' : 'rgba(212,160,67,0.15)') }}; color: {{ $t->status === 'resolved' || $t->status === 'closed' ? 'var(--success)' : ($t->status === 'awaiting_user' ? 'var(--warning)' : 'var(--gold)') }};">
              {{ strtoupper(str_replace('_', ' ', $t->status)) }}
            </span>
          </td>
          <td style="padding: 10px; text-align: right; font-size: 11px; color: var(--text-secondary);">{{ \Carbon\Carbon::parse($t->updated_at)->diffForHumans() }}</td>
          <td style="padding: 10px; text-align: center;">
            <a href="{{ route('app.user.tickets.show', $t->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 4px 12px; border-radius: 4px; text-decoration: none; font-size: 11px;">View</a>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endsection
