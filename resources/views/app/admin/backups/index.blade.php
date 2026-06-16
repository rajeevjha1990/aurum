@extends('app.layouts.authenticated')
@section('title', 'Backups')
@section('page-title', 'Database Backups')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>💾 Database Backups</h1>
    <p style="color: var(--text-secondary);">Create · Download · Restore (manually)</p>
  </div>
  <div style="display: flex; gap: 8px;">
    <form method="POST" action="{{ route('app.admin.backups.create') }}">
      @csrf
      <button type="submit" onclick="this.disabled=true; this.textContent='Creating...'; this.form.submit();" class="form-button" style="padding: 10px 24px; width: auto;">📸 Create Backup Now</button>
    </form>
    <form method="POST" action="{{ route('app.admin.backups.cleanup') }}">
      @csrf
      <button type="submit" onclick="return confirm('Delete backups older than 30 most recent?')" style="background: rgba(245,158,11,0.1); border: 1px solid var(--warning); color: var(--warning); padding: 10px 20px; border-radius: 4px; cursor: pointer;">🧹 Cleanup Old</button>
    </form>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Backups</div>
    <div class="stat-value" style="color: var(--gold);">{{ $stats['total_backups'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Completed</div>
    <div class="stat-value" style="color: var(--success);">{{ $stats['completed'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Failed</div>
    <div class="stat-value" style="color: {{ $stats['failed'] > 0 ? 'var(--error)' : 'var(--text-muted)' }};">{{ $stats['failed'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Size</div>
    <div class="stat-value">{{ $stats['total_size_human'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Last Backup</div>
    <div class="stat-value" style="font-size: 16px;">
      {{ $stats['last_backup'] ? \Carbon\Carbon::parse($stats['last_backup']->completed_at)->diffForHumans() : 'Never' }}
    </div>
  </div>
</div>

@if(count($backups) === 0)
<div class="card" style="margin-top: 24px;">
  <div style="text-align: center; padding: 60px; color: var(--text-secondary);">
    <div style="font-size: 64px; opacity: 0.3;">💾</div>
    <p style="margin-top: 16px;">No backups yet</p>
    <p style="font-size: 12px;">Click "Create Backup Now" to make your first backup</p>
  </div>
</div>
@else
<div class="card" style="margin-top: 24px;">
  <h2>Backup History ({{ count($backups) }})</h2>
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">Reference</th>
          <th style="padding: 8px; text-align: center;">Type</th>
          <th style="padding: 8px; text-align: center;">Status</th>
          <th style="padding: 8px; text-align: right;">Size</th>
          <th style="padding: 8px; text-align: right;">Tables</th>
          <th style="padding: 8px; text-align: right;">Records</th>
          <th style="padding: 8px; text-align: right;">Duration</th>
          <th style="padding: 8px; text-align: left;">By</th>
          <th style="padding: 8px; text-align: right;">When</th>
          <th style="padding: 8px; text-align: center;">Actions</th>
        </tr>
      </thead>
      <tbody>
        @foreach($backups as $b)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 6px; font-family: monospace; font-size: 11px;">{{ $b->reference }}</td>
          <td style="padding: 6px; text-align: center; font-size: 10px;">{{ strtoupper($b->type) }}</td>
          <td style="padding: 6px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $b->status === 'completed' ? 'rgba(16,185,129,0.15)' : ($b->status === 'failed' ? 'rgba(239,68,68,0.15)' : 'rgba(245,158,11,0.15)') }}; color: {{ $b->status === 'completed' ? 'var(--success)' : ($b->status === 'failed' ? 'var(--error)' : 'var(--warning)') }};">
              {{ strtoupper($b->status) }}
            </span>
          </td>
          <td style="padding: 6px; text-align: right;">{{ $b->size_bytes > 0 ? round($b->size_bytes / 1024, 2) . ' KB' : '-' }}</td>
          <td style="padding: 6px; text-align: right;">{{ $b->tables_included ? count(json_decode($b->tables_included, true) ?? []) : '-' }}</td>
          <td style="padding: 6px; text-align: right;">{{ number_format($b->records_count) }}</td>
          <td style="padding: 6px; text-align: right;">{{ $b->duration_seconds }}s</td>
          <td style="padding: 6px;">{{ $b->triggered_by_name ?? 'system' }}</td>
          <td style="padding: 6px; text-align: right; font-size: 11px; color: var(--text-secondary);">{{ \Carbon\Carbon::parse($b->created_at)->diffForHumans() }}</td>
          <td style="padding: 6px; text-align: center;">
            @if($b->status === 'completed')
            <a href="{{ route('app.admin.backups.download', $b->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 3px 10px; border-radius: 4px; text-decoration: none; font-size: 10px; margin-right: 4px;">⬇ Download</a>
            @endif
            <form method="POST" action="{{ route('app.admin.backups.delete', $b->id) }}" style="display: inline;">
              @csrf
              <button type="submit" onclick="return confirm('Delete this backup permanently?')" style="background: rgba(239,68,68,0.1); border: 1px solid var(--error); color: var(--error); padding: 3px 10px; border-radius: 4px; cursor: pointer; font-size: 10px;">🗑</button>
            </form>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

<div class="card" style="margin-top: 24px; background: rgba(245,158,11,0.05); border: 1px solid rgba(245,158,11,0.2);">
  <h3 style="color: var(--warning);">⚠️ Important Notes</h3>
  <ul style="margin-top: 12px; color: var(--text-secondary); font-size: 13px; line-height: 1.7;">
    <li>Backups are stored on the same server · Download for offsite safety</li>
    <li>Each backup includes ALL aurum_* tables</li>
    <li>Files are GZIP compressed (.sql.gz format)</li>
    <li>To restore: Decompress and run via mysql command line</li>
    <li>Recommend: Create backup before any major operation</li>
    <li>Recommend: Daily auto-backup via cron (setup separately)</li>
  </ul>
</div>
@endsection
