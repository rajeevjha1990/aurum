@extends('app.layouts.authenticated')

@section('title', 'KYC Review · ' . $submission->user_name)
@section('page-title', 'KYC Review: ' . $submission->user_name)

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.kyc') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to KYC List</a>
  <h1 style="margin-top: 8px;">Review KYC Submission #{{ $submission->id }}</h1>
  <p style="color: var(--text-secondary);">{{ $submission->user_name }} · {{ $submission->user_email }}</p>
</div>

{{-- Status Banner --}}
<div class="card" style="margin-bottom: 24px; background: {{ $submission->status === 'pending' ? 'linear-gradient(135deg, var(--bg-card) 0%, rgba(245,158,11,0.1) 100%)' : ($submission->status === 'approved' ? 'linear-gradient(135deg, var(--bg-card) 0%, rgba(16,185,129,0.1) 100%)' : 'linear-gradient(135deg, var(--bg-card) 0%, rgba(239,68,68,0.1) 100%)') }};">
  <div style="display: flex; justify-content: space-between; align-items: center;">
    <div>
      <div class="stat-label">Current Status</div>
      <div style="font-size: 28px; font-family: 'Cormorant Garamond'; color: {{ $submission->status === 'pending' ? 'var(--warning)' : ($submission->status === 'approved' ? 'var(--success)' : 'var(--error)') }}; margin-top: 4px;">
        {{ strtoupper($submission->status) }}
      </div>
      @if($submission->reviewed_at)
        <div style="font-size: 12px; color: var(--text-secondary); margin-top: 4px;">
          Reviewed: {{ \Carbon\Carbon::parse($submission->reviewed_at)->format('M j, Y · g:i A') }}
        </div>
      @endif
    </div>
    <div style="text-align: right;">
      <div class="stat-label">User KYC Verified</div>
      <div style="font-size: 22px; color: {{ $submission->is_kyc_verified ? 'var(--success)' : 'var(--text-muted)' }}; margin-top: 4px;">
        {{ $submission->is_kyc_verified ? '✓ VERIFIED' : '✗ NOT VERIFIED' }}
      </div>
    </div>
  </div>
</div>

{{-- Submission Details --}}
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px;">
  <div class="card">
    <h3>Personal Details</h3>
    <table style="width: 100%; margin-top: 12px; font-size: 13px;">
      <tr>
        <td style="padding: 6px; color: var(--text-secondary);">Name:</td>
        <td style="padding: 6px;">{{ $submission->user_name }}</td>
      </tr>
      <tr>
        <td style="padding: 6px; color: var(--text-secondary);">Email:</td>
        <td style="padding: 6px;">{{ $submission->user_email }}</td>
      </tr>
      <tr>
        <td style="padding: 6px; color: var(--text-secondary);">Phone:</td>
        <td style="padding: 6px;">{{ $submission->user_phone ?? '—' }}</td>
      </tr>
      <tr>
        <td style="padding: 6px; color: var(--text-secondary);">Role:</td>
        <td style="padding: 6px;">{{ strtoupper($submission->user_role) }}</td>
      </tr>
    </table>
  </div>
  
  <div class="card">
    <h3>Identity Documents</h3>
    <table style="width: 100%; margin-top: 12px; font-size: 13px;">
      <tr>
        <td style="padding: 6px; color: var(--text-secondary);">PAN Number:</td>
        <td style="padding: 6px; font-family: monospace;">{{ $submission->pan_number ?? '—' }}</td>
      </tr>
      <tr>
        <td style="padding: 6px; color: var(--text-secondary);">Aadhaar:</td>
        <td style="padding: 6px; font-family: monospace;">
          @if($submission->aadhaar_number)
            {{ substr($submission->aadhaar_number, 0, 4) }} {{ substr($submission->aadhaar_number, 4, 4) }} {{ substr($submission->aadhaar_number, -4) }}
          @else — @endif
        </td>
      </tr>
    </table>
  </div>
</div>

{{-- Address --}}
<div class="card" style="margin-bottom: 16px;">
  <h3>Address</h3>
  <div style="margin-top: 12px; color: var(--text-secondary); font-size: 14px; line-height: 1.6;">
    {{ $submission->address_line1 ?? '—' }}<br>
    @if($submission->address_line2){{ $submission->address_line2 }}<br>@endif
    {{ $submission->city ?? '—' }}, {{ $submission->state ?? '—' }} - {{ $submission->pincode ?? '—' }}<br>
    {{ $submission->country ?? 'IN' }}
  </div>
</div>

{{-- Documents Uploaded --}}
@if($documents->count() > 0)
<div class="card" style="margin-bottom: 16px;">
  <h3>Uploaded Documents ({{ $documents->count() }})</h3>
  <div style="margin-top: 16px;">
    @foreach($documents as $doc)
    <div style="padding: 10px; border: 1px solid var(--border); border-radius: 6px; margin-bottom: 8px;">
      <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
          <strong>{{ str_replace('_', ' ', strtoupper($doc->document_type)) }}</strong>
          <div style="font-size: 11px; color: var(--text-muted);">{{ $doc->file_name }} · {{ round($doc->file_size_bytes / 1024, 1) }} KB</div>
        </div>
        <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $doc->verification_status === 'verified' ? 'rgba(16,185,129,0.1)' : 'rgba(245,158,11,0.1)' }}; color: {{ $doc->verification_status === 'verified' ? 'var(--success)' : 'var(--warning)' }};">
          {{ strtoupper($doc->verification_status ?? 'pending') }}
        </span>
      </div>
    </div>
    @endforeach
  </div>
</div>
@endif

{{-- Approval/Rejection Actions --}}
@if($submission->status === 'pending')
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
  <div class="card" style="border: 1px solid rgba(16,185,129,0.3);">
    <h3 style="color: var(--success);">✓ Approve KYC</h3>
    <form method="POST" action="{{ route('app.admin.kyc.approve', $submission->id) }}" style="margin-top: 12px;">
      @csrf
      <div class="form-group">
        <label class="form-label">Admin Notes (optional)</label>
        <input type="text" name="notes" class="form-input" placeholder="Verification notes">
      </div>
      <button type="submit" onclick="return confirm('Approve KYC and verify user?')" class="form-button" style="background: var(--success); border-color: var(--success);">✓ Approve</button>
    </form>
  </div>
  
  <div class="card" style="border: 1px solid rgba(239,68,68,0.3);">
    <h3 style="color: var(--error);">✗ Reject KYC</h3>
    <form method="POST" action="{{ route('app.admin.kyc.reject', $submission->id) }}" style="margin-top: 12px;">
      @csrf
      <div class="form-group">
        <label class="form-label">Rejection Reason (required)</label>
        <input type="text" name="reason" class="form-input" placeholder="Why rejected?" required>
      </div>
      <button type="submit" onclick="return confirm('Reject KYC?')" class="form-button" style="background: var(--error); border-color: var(--error);">✗ Reject</button>
    </form>
  </div>
</div>
@else
<div class="card">
  <h3>Review History</h3>
  <p style="color: var(--text-secondary); font-size: 13px; margin-top: 12px;">
    @if($submission->status === 'approved')
      <strong style="color: var(--success);">✓ Approved</strong> on {{ \Carbon\Carbon::parse($submission->reviewed_at)->format('M j, Y · g:i A') }}<br>
      @if($submission->admin_notes)
        Notes: {{ $submission->admin_notes }}
      @endif
    @else
      <strong style="color: var(--error);">✗ Rejected</strong> on {{ \Carbon\Carbon::parse($submission->reviewed_at)->format('M j, Y · g:i A') }}<br>
      @if($submission->rejection_reason)
        Reason: {{ $submission->rejection_reason }}
      @endif
    @endif
  </p>
</div>
@endif
@endsection
