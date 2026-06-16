@extends('app.layouts.authenticated')
@section('title', 'Notifications')
@section('page-title', 'Notifications')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>Notifications</h1>
    <p style="color: var(--text-secondary);">{{ $unreadCount }} unread · {{ count($notifications) }} total</p>
  </div>
  <div style="display: flex; gap: 8px;">
    <a href="{{ route('app.user.notifications', ['unread' => $unreadOnly ? 0 : 1]) }}" class="form-button" style="width: auto; padding: 10px 20px; background: var(--bg-card); border: 1px solid var(--gold-border); color: var(--gold); text-decoration: none;">
      {{ $unreadOnly ? 'Show All' : 'Show Unread Only' }}
    </a>
    @if($unreadCount > 0)
    <form method="POST" action="{{ route('app.user.notifications.read-all') }}">
      @csrf
      <button type="submit" class="form-button" style="width: auto; padding: 10px 20px;">✓ Mark All Read</button>
    </form>
    @endif
  </div>
</div>

<div class="card">
  @if(count($notifications) === 0)
    <div style="text-align: center; padding: 60px 20px; color: var(--text-secondary);">
      <div style="font-size: 64px; opacity: 0.3;">🔔</div>
      <p style="margin-top: 16px;">{{ $unreadOnly ? 'No unread notifications' : 'No notifications yet' }}</p>
    </div>
  @else
  <div>
    @foreach($notifications as $n)
    <div style="padding: 16px; border-bottom: 1px solid var(--border); display: flex; gap: 16px; align-items: flex-start; {{ !$n->is_read ? 'background: rgba(212,160,67,0.05);' : '' }}">
      <div style="font-size: 32px;">{{ $n->icon ?? '🔔' }}</div>
      <div style="flex: 1;">
        <div style="display: flex; justify-content: space-between; align-items: baseline;">
          <div>
            <strong style="color: {{ $n->severity === 'error' ? 'var(--error)' : ($n->severity === 'warning' ? 'var(--warning)' : ($n->severity === 'success' ? 'var(--success)' : 'var(--text)')) }};">
              {{ $n->title }}
            </strong>
            @if(!$n->is_read)
              <span style="margin-left: 8px; padding: 2px 8px; border-radius: 50px; background: var(--gold-soft); color: var(--gold); font-size: 10px;">NEW</span>
            @endif
            <span style="margin-left: 8px; padding: 2px 8px; border-radius: 4px; background: var(--bg); font-size: 10px; color: var(--text-secondary);">{{ strtoupper($n->category) }}</span>
          </div>
          <small style="color: var(--text-muted); font-size: 11px;">{{ \Carbon\Carbon::parse($n->created_at)->diffForHumans() }}</small>
        </div>
        <p style="margin-top: 6px; color: var(--text-secondary); font-size: 13px;">{{ $n->message }}</p>
        
        <div style="margin-top: 8px; display: flex; gap: 8px;">
          @if($n->action_url)
          <a href="{{ $n->action_url }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 4px 12px; border-radius: 4px; text-decoration: none; font-size: 11px;">{{ $n->action_label ?? 'View' }}</a>
          @endif
          @if(!$n->is_read)
          <form method="POST" action="{{ route('app.user.notifications.read', $n->id) }}" style="display: inline;">
            @csrf
            <button type="submit" style="background: transparent; border: 1px solid var(--border); color: var(--text-secondary); padding: 4px 12px; border-radius: 4px; cursor: pointer; font-size: 11px;">Mark Read</button>
          </form>
          @endif
        </div>
      </div>
    </div>
    @endforeach
  </div>
  @endif
</div>
@endsection
