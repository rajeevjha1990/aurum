@extends('app.layouts.authenticated')

@section('title', 'KYC Reviews · Aurum Admin')
@section('page-title', 'KYC Submissions')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>KYC Reviews</h1>
  <p style="color: var(--text-secondary);">User identity verification · PAN + Aadhaar + Address proof</p>
</div>

{{-- Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Submissions</div>
    <div class="stat-value">{{ $stats['total'] }}</div>
    <div class="stat-extra">All time</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending Review</div>
    <div class="stat-value" style="color: var(--warning);">{{ $stats['pending'] }}</div>
    <div class="stat-extra">Awaiting action</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Approved</div>
    <div class="stat-value" style="color: var(--success);">{{ $stats['approved'] }}</div>
    <div class="stat-extra">Verified</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Rejected</div>
    <div class="stat-value" style="color: var(--error);">{{ $stats['rejected'] }}</div>
    <div class="stat-extra">Need resubmission</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Verified Users</div>
    <div class="stat-value">{{ $stats['verified_users'] }}</div>
    <div class="stat-extra">KYC complete</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Unverified</div>
    <div class="stat-value" style="color: var(--text-muted);">{{ $stats['unverified_users'] }}</div>
    <div class="stat-extra">Pending KYC</div>
  </div>
</div>

{{-- Quick: Create Test KYC --}}
<div class="card" style="margin-top: 24px; background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%);">
  <h2>🧪 Create Test KYC Submission</h2>
  <p style="color: var(--text-secondary); font-size: 13px;">For demo · creates fake KYC for selected user · then test approve/reject flow</p>
  
  <form method="POST" action="{{ route('app.admin.kyc.create-test') }}" style="margin-top: 16px;">
    @csrf
    <div style="display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: end;">
      <div>
        <label class="form-label">Select User</label>
        <select name="user_id" class="form-input" required>
          <option value="">Choose user...</option>
          @foreach(\DB::table('aurum_users')->where('is_kyc_verified', 0)->orderBy('name')->get() as $user)
            <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
          @endforeach
        </select>
      </div>
      <div>
        <button type="submit" class="form-button" style="padding: 14px 20px;">Submit Test KYC</button>
      </div>
    </div>
  </form>
</div>

{{-- Submissions Table --}}
<div class="card" style="margin-top: 24px;">
  <h2>Submissions ({{ $submissions->count() }})</h2>
  
  @if($submissions->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">📝</div>
      <p style="margin-top: 12px;">No KYC submissions yet</p>
      <p style="font-size: 12px; margin-top: 8px;">Create test KYC above to see workflow</p>
    </div>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">ID</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">User</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">PAN</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Aadhaar</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">City</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Status</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Submitted</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Action</th>
          </tr>
        </thead>
        <tbody>
          @foreach($submissions as $sub)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">#{{ $sub->id }}</td>
            <td style="padding: 10px;">
              <div>{{ $sub->user_name ?? '—' }}</div>
              <div style="font-size: 11px; color: var(--text-muted);">{{ $sub->user_email }}</div>
            </td>
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $sub->pan_number ?? '—' }}</td>
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">
              {{ $sub->aadhaar_number ? substr($sub->aadhaar_number, 0, 4) . '****' . substr($sub->aadhaar_number, -4) : '—' }}
            </td>
            <td style="padding: 10px;">{{ $sub->city ?? '—' }}, {{ $sub->state ?? '—' }}</td>
            <td style="padding: 10px; text-align: center;">
              <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $sub->status === 'pending' ? 'rgba(245,158,11,0.1)' : ($sub->status === 'approved' ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)') }}; color: {{ $sub->status === 'pending' ? 'var(--warning)' : ($sub->status === 'approved' ? 'var(--success)' : 'var(--error)') }};">
                {{ strtoupper($sub->status) }}
              </span>
            </td>
            <td style="padding: 10px; text-align: right; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($sub->submitted_at ?? $sub->created_at)->diffForHumans() }}</td>
            <td style="padding: 10px; text-align: center;">
              <a href="{{ route('app.admin.kyc.show', $sub->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 4px 12px; border-radius: 4px; text-decoration: none; font-size: 11px;">Review</a>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
