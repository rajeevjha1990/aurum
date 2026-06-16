@extends('app.layouts.authenticated')
@section('title', 'Ticket · ' . $ticket->reference)
@section('page-title', $ticket->subject)

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.support') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Tickets</a>
  <h1 style="margin-top: 8px;">{{ $ticket->subject }}</h1>
  <p style="color: var(--text-secondary);">
    <strong>{{ $ticket->user_name }}</strong> ({{ $ticket->user_email }}) · 
    {{ $ticket->reference }} · 
    {{ strtoupper($ticket->category) }} ·
    <span style="color: {{ in_array($ticket->priority, ['urgent', 'high']) ? 'var(--error)' : 'var(--warning)' }};">{{ strtoupper($ticket->priority) }}</span>
  </p>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 16px;">
  <div>
    {{-- Conversation --}}
    <div class="card">
      <h3>Conversation</h3>
      <div style="margin-top: 16px;">
        @foreach($ticket->messages as $msg)
        <div style="margin-bottom: 16px; padding: 12px 16px; background: {{ $msg->is_internal_note ? 'rgba(245,158,11,0.1)' : ($msg->sender_role === 'admin' ? 'var(--gold-soft)' : 'var(--bg)') }}; border-radius: 8px; border-left: 3px solid {{ $msg->is_internal_note ? 'var(--warning)' : ($msg->sender_role === 'admin' ? 'var(--gold)' : 'var(--border)') }};">
          <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
            <strong style="color: {{ $msg->is_internal_note ? 'var(--warning)' : ($msg->sender_role === 'admin' ? 'var(--gold)' : 'var(--text)') }};">
              {{ $msg->is_internal_note ? '📝 Internal: ' . $msg->sender_name : ($msg->sender_role === 'admin' ? '🛡 ' . $msg->sender_name : '👤 ' . $msg->sender_name) }}
            </strong>
            <small style="color: var(--text-muted);">{{ \Carbon\Carbon::parse($msg->created_at)->format('M j · g:i A') }}</small>
          </div>
          <p style="white-space: pre-wrap; margin: 0;">{{ $msg->message }}</p>
        </div>
        @endforeach
      </div>
    </div>
    
    {{-- Reply Form --}}
    @if($ticket->status !== 'closed')
    <div class="card" style="margin-top: 16px;">
      <h3>Reply</h3>
      <form method="POST" action="{{ route('app.admin.support.reply', $ticket->id) }}" style="margin-top: 12px;">
        @csrf
        <div class="form-group">
          <textarea name="message" class="form-input" rows="6" required></textarea>
        </div>
        <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
          <input type="checkbox" name="internal_note" value="1">
          <span style="font-size: 13px;">Internal Note (not visible to user)</span>
        </label>
        <button type="submit" class="form-button">Send Reply</button>
      </form>
    </div>
    @endif
  </div>
  
  <div>
    <div class="card">
      <h3>Status</h3>
      <form method="POST" action="{{ route('app.admin.support.status', $ticket->id) }}" style="margin-top: 12px;">
        @csrf
        <select name="status" class="form-input" onchange="this.form.submit()">
          @foreach(['open', 'in_progress', 'awaiting_user', 'resolved', 'closed'] as $s)
          <option value="{{ $s }}" {{ $ticket->status === $s ? 'selected' : '' }}>{{ strtoupper(str_replace('_', ' ', $s)) }}</option>
          @endforeach
        </select>
      </form>
    </div>
    
    <div class="card" style="margin-top: 16px;">
      <h3>Info</h3>
      <table style="width: 100%; font-size: 12px; margin-top: 12px;">
        <tr><td style="padding: 4px; color: var(--text-secondary);">Created:</td><td style="padding: 4px;">{{ \Carbon\Carbon::parse($ticket->created_at)->format('M j · g:i A') }}</td></tr>
        @if($ticket->first_response_at)
        <tr><td style="padding: 4px; color: var(--text-secondary);">First Reply:</td><td style="padding: 4px;">{{ \Carbon\Carbon::parse($ticket->first_response_at)->diffForHumans($ticket->created_at) }}</td></tr>
        @endif
        <tr><td style="padding: 4px; color: var(--text-secondary);">Messages:</td><td style="padding: 4px;">User: {{ $ticket->user_message_count }} · Admin: {{ $ticket->admin_message_count }}</td></tr>
        @if($ticket->resolved_at)
        <tr><td style="padding: 4px; color: var(--text-secondary);">Resolved:</td><td style="padding: 4px; color: var(--success);">{{ \Carbon\Carbon::parse($ticket->resolved_at)->format('M j · g:i A') }}</td></tr>
        @endif
      </table>
    </div>
  </div>
</div>
@endsection
