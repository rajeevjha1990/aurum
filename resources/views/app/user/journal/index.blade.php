@extends('app.layouts.authenticated')
@section('title', 'Trade Journal')
@section('page-title', 'Trade Journal')

@section('content')

{{-- STATS --}}
<div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 14px; margin-bottom: 18px;">
  <div class="stat-card">
    <div class="stat-label">total entries</div>
    <div class="stat-value">{{ $stats['total_entries'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">pre-trade</div>
    <div class="stat-value t-gold">{{ $stats['pre_trade'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">post-trade</div>
    <div class="stat-value">{{ $stats['post_trade'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">reflections</div>
    <div class="stat-value">{{ $stats['reflections'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">pinned</div>
    <div class="stat-value t-warn">{{ $stats['pinned'] }}</div>
  </div>
</div>

@if(session('success'))
<div style="padding: 12px 16px; background: rgba(45,157,107,0.1); border: 1px solid var(--success); border-radius: 6px; margin-bottom: 16px; color: var(--success-bright); font-size: 13px;">
  <i class="ti ti-check"></i> {{ session('success') }}
</div>
@endif

<div style="display: grid; grid-template-columns: 380px 1fr; gap: 18px;">

  {{-- LEFT · New Entry Form --}}
  <div class="card" style="padding: 0; height: fit-content; position: sticky; top: 90px;">
    <div class="card-header">
      <span class="card-title">New Entry</span>
      <span class="num-xs t-muted">Capture thoughts</span>
    </div>
    
    <form method="POST" action="{{ route('app.user.journal.store') }}" style="padding: 18px;">
      @csrf
      
      <div class="form-group" style="margin-bottom: 12px;">
        <label class="form-label">Entry Type</label>
        <select name="entry_type" class="form-input" required>
          <option value="note">📝 Note</option>
          <option value="pre_trade">⏳ Pre-Trade Analysis</option>
          <option value="post_trade">📊 Post-Trade Review</option>
          <option value="reflection">💭 Reflection</option>
        </select>
      </div>
      
      <div class="form-group" style="margin-bottom: 12px;">
        <label class="form-label">Linked Trade (optional)</label>
        <select name="virtual_trade_id" class="form-input">
          <option value="">-- Standalone Entry --</option>
          @foreach($recentTrades as $rt)
          <option value="{{ $rt->id }}">{{ strtoupper($rt->trade_type) }} {{ $rt->lot_size }} · {{ \Carbon\Carbon::parse($rt->closed_at)->format('M j') }} · {{ ($rt->net_pnl_usc ?? 0) >= 0 ? '+' : '' }}{{ number_format($rt->net_pnl_usc ?? 0) }} USC</option>
          @endforeach
        </select>
      </div>
      
      <div class="form-group" style="margin-bottom: 12px;">
        <label class="form-label">Title</label>
        <input type="text" name="title" class="form-input" required placeholder="e.g. London breakout setup" maxlength="200">
      </div>
      
      <div class="form-group" style="margin-bottom: 12px;">
        <label class="form-label">Content</label>
        <textarea name="content" class="form-input" required rows="5" placeholder="Your analysis, thoughts, lessons learned..." style="min-height: 120px; resize: vertical;"></textarea>
      </div>
      
      <div class="form-group" style="margin-bottom: 12px;">
        <label class="form-label">Mood</label>
        <select name="mood" class="form-input" required>
          <option value="confident">😎 Confident</option>
          <option value="cautious">🤔 Cautious</option>
          <option value="neutral" selected>😐 Neutral</option>
          <option value="fearful">😰 Fearful</option>
          <option value="greedy">🤑 Greedy</option>
          <option value="frustrated">😤 Frustrated</option>
          <option value="euphoric">🚀 Euphoric</option>
        </select>
      </div>
      
      <div class="form-group" style="margin-bottom: 12px;">
        <label class="form-label">Tags (comma separated)</label>
        <input type="text" name="tags" class="form-input" placeholder="breakout, news, fomo, london">
      </div>
      
      <div class="form-group" style="margin-bottom: 12px;">
        <label class="form-label">Rating (1-5 stars · optional)</label>
        <input type="number" name="rating" class="form-input" min="1" max="5" placeholder="Trade quality (1=worst, 5=best)">
      </div>
      
      <button type="submit" class="form-button">
        <i class="ti ti-plus"></i> Add Entry
      </button>
    </form>
  </div>

  {{-- RIGHT · Entries List --}}
  <div>
    
    {{-- Filters --}}
    <div class="card" style="margin-bottom: 14px;">
      <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
        <span class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em; margin-right: 8px;">Filter:</span>
        <a href="?" class="btn {{ !$type && !$mood ? '' : 'btn-outline' }}" style="padding: 6px 12px; font-size: 11px;">All</a>
        <a href="?type=pre_trade" class="btn {{ $type === 'pre_trade' ? '' : 'btn-outline' }}" style="padding: 6px 12px; font-size: 11px;">⏳ Pre-Trade</a>
        <a href="?type=post_trade" class="btn {{ $type === 'post_trade' ? '' : 'btn-outline' }}" style="padding: 6px 12px; font-size: 11px;">📊 Post-Trade</a>
        <a href="?type=reflection" class="btn {{ $type === 'reflection' ? '' : 'btn-outline' }}" style="padding: 6px 12px; font-size: 11px;">💭 Reflection</a>
        <a href="?type=note" class="btn {{ $type === 'note' ? '' : 'btn-outline' }}" style="padding: 6px 12px; font-size: 11px;">📝 Note</a>
      </div>
    </div>
    
    @if(count($entries) === 0)
    <div class="card">
      <div style="padding: 60px 20px; text-align: center;">
        <i class="ti ti-notebook" style="font-size: 48px; color: var(--text-faint);"></i>
        <p style="margin-top: 12px; color: var(--text-muted); font-size: 13px;">No journal entries yet</p>
        <p style="margin-top: 4px; color: var(--text-faint); font-size: 11px;">Start writing your trading thoughts</p>
      </div>
    </div>
    @else
    
    @foreach($entries as $e)
    @php
      $tags = $e->tags ? json_decode($e->tags, true) : [];
      $moodEmojis = ['confident' => '😎', 'cautious' => '🤔', 'fearful' => '😰', 'greedy' => '🤑', 'neutral' => '😐', 'frustrated' => '😤', 'euphoric' => '🚀'];
      $typeIcons = ['pre_trade' => '⏳', 'post_trade' => '📊', 'reflection' => '💭', 'note' => '📝'];
    @endphp
    <div class="card" style="margin-bottom: 14px; {{ $e->is_pinned ? 'border-left: 3px solid var(--warning);' : '' }}">
      <div style="display: flex; justify-content: space-between; align-items: start;">
        <div style="flex: 1;">
          <div style="display: flex; gap: 8px; align-items: center; margin-bottom: 6px;">
            <span class="pill" style="background: var(--gold-soft); color: var(--gold-bright); font-size: 10px;">
              {{ $typeIcons[$e->entry_type] ?? '📝' }} {{ strtoupper(str_replace('_', ' ', $e->entry_type)) }}
            </span>
            <span class="pill" style="background: rgba(96,165,250,0.15); color: #60A5FA; font-size: 10px;">
              {{ $moodEmojis[$e->mood] ?? '😐' }} {{ ucfirst($e->mood) }}
            </span>
            @if($e->rating)
            <span style="color: var(--warning); font-size: 12px;">
              @for($i = 1; $i <= 5; $i++)
                {{ $i <= $e->rating ? '★' : '☆' }}
              @endfor
            </span>
            @endif
            @if($e->is_pinned)
            <span class="pill pill-warn" style="font-size: 10px;"><i class="ti ti-pin"></i> PINNED</span>
            @endif
          </div>
          
          <h3 style="font-size: 16px; margin-bottom: 6px;">{{ $e->title }}</h3>
          
          <p style="color: var(--text-secondary); font-size: 13px; line-height: 1.6; white-space: pre-line;">{{ $e->content }}</p>
          
          @if(!empty($tags))
          <div style="margin-top: 10px; display: flex; gap: 4px; flex-wrap: wrap;">
            @foreach($tags as $tag)
            <span style="padding: 2px 8px; background: var(--bg); border: 1px solid var(--border-soft); border-radius: 4px; font-size: 10px; color: var(--text-muted);">#{{ $tag }}</span>
            @endforeach
          </div>
          @endif
          
          @if($e->trade_reference)
          <div style="margin-top: 10px; padding: 10px 12px; background: var(--bg); border-radius: 6px; font-size: 12px;">
            <span class="t-muted">Linked trade:</span>
            <span style="font-family: 'Geist Mono', monospace;">{{ $e->trade_reference }}</span> ·
            <span class="pill {{ $e->trade_type === 'buy' ? 'pill-buy' : 'pill-sell' }}" style="font-size: 9px;">{{ strtoupper($e->trade_type) }}</span>
            <span class="num {{ ($e->net_pnl_usc ?? 0) >= 0 ? 't-buy' : 't-sell' }}">{{ ($e->net_pnl_usc ?? 0) >= 0 ? '+' : '' }}{{ number_format($e->net_pnl_usc ?? 0) }} USC</span>
          </div>
          @endif
        </div>
        
        <div style="text-align: right; display: flex; flex-direction: column; gap: 6px; align-items: end;">
          <small class="t-muted">{{ \Carbon\Carbon::parse($e->created_at)->diffForHumans() }}</small>
          <div style="display: flex; gap: 4px;">
            <form method="POST" action="{{ route('app.user.journal.pin', $e->id) }}" style="display: inline;">
              @csrf
              <button type="submit" class="btn btn-outline" style="padding: 4px 8px; font-size: 10px;">
                <i class="ti ti-{{ $e->is_pinned ? 'pin-filled' : 'pin' }}"></i>
              </button>
            </form>
            <form method="POST" action="{{ route('app.user.journal.delete', $e->id) }}" style="display: inline;">
              @csrf
              <button type="submit" onclick="return confirm('Delete this entry?')" style="background: rgba(208,69,69,0.1); border: 1px solid var(--error); color: var(--error-bright); padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 10px;">
                <i class="ti ti-trash"></i>
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
    @endforeach
    
    @endif
    
  </div>
</div>

@endsection
