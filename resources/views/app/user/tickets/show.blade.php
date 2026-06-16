@extends('app.layouts.authenticated')
@section('title', 'Ticket · ' . $ticket->reference)
@section('page-title', $ticket->subject)

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.user.tickets') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Tickets</a>
  <h1 style="margin-top: 8px;">{{ $ticket->subject }}</h1>
  <p style="color: var(--text-secondary);">
    {{ $ticket->reference }} · 
    <span style="color: var(--gold);">{{ strtoupper($ticket->category) }}</span> · 
    <span style="color: {{ in_array($ticket->priority, ['urgent', 'high']) ? 'var(--error)' : 'var(--warning)' }};">{{ strtoupper($ticket->priority) }}</span> · 
    Status: <span style="color: {{ $ticket->status === 'resolved' ? 'var(--success)' : 'var(--gold)' }};">{{ strtoupper(str_replace('_', ' ', $ticket->status)) }}</span>
  </p>
</div>

<div class="card" style="margin-bottom: 16px;">
  <h3>Conversation</h3>
  <div style="margin-top: 16px;">
    @foreach($ticket->messages as $msg)
      @if(!$msg->is_internal_note)
      <div style="margin-bottom: 16px; padding: 12px 16px; background: {{ $msg->sender_role === 'admin' ? 'var(--gold-soft)' : 'var(--bg)' }}; border-radius: 8px; border-left: 3px solid {{ $msg->sender_role === 'admin' ? 'var(--gold)' : 'var(--border)' }};">
        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
          <strong style="color: {{ $msg->sender_role === 'admin' ? 'var(--gold)' : 'var(--text)' }};">
            {{ $msg->sender_role === 'admin' ? '🛡 ' . ($msg->sender_name ?? 'Admin') : '👤 You' }}
          </strong>
          <small style="color: var(--text-muted);">{{ \Carbon\Carbon::parse($msg->created_at)->format('M j · g:i A') }}</small>
        </div>
        <p style="white-space: pre-wrap; margin: 0;">{{ $msg->message }}</p>
      </div>
      @endif
    @endforeach
  </div>
</div>

@if($ticket->status !== 'closed')
<div class="card">
  <h3>Reply</h3>
  <form method="POST" action="{{ route('app.user.tickets.reply', $ticket->id) }}" style="margin-top: 12px;">
    @csrf
    <div class="form-group">
      <textarea name="message" class="form-input" rows="4" maxlength="5000" required placeholder="Type your reply..."></textarea>
    </div>
    <button type="submit" class="form-button">Send Reply</button>
  </form>
</div>

<div class="card" style="margin-top: 16px;">
  <form method="POST" action="{{ route('app.user.tickets.close', $ticket->id) }}">
    @csrf
    <button type="submit" onclick="return confirm('Close this ticket?')" style="background: rgba(239,68,68,0.1); border: 1px solid var(--error); color: var(--error); padding: 8px 16px; border-radius: 4px; cursor: pointer;">Close Ticket</button>
  </form>
</div>
@else
<div class="card" style="background: rgba(16,185,129,0.05); border: 1px solid var(--success);">
  <p style="color: var(--success);">✓ This ticket is closed</p>
</div>
@endif
@endsection
