@extends('app.layouts.authenticated')
@section('title', 'My Referred Users')
@section('page-title', 'My Referred Users')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.agent.dashboard') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Dashboard</a>
  <h1 style="margin-top: 8px;">All Referred Users ({{ $users->count() }})</h1>
</div>

<div class="card">
  @if($users->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <p>No referrals yet</p>
    </div>
  @else
  <div style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 10px; text-align: left;">Name</th>
          <th style="padding: 10px; text-align: left;">Email</th>
          <th style="padding: 10px; text-align: left;">Phone</th>
          <th style="padding: 10px; text-align: center;">KYC</th>
          <th style="padding: 10px; text-align: right;">Wallet</th>
          <th style="padding: 10px; text-align: center;">Trades</th>
          <th style="padding: 10px; text-align: center;">Open</th>
          <th style="padding: 10px; text-align: right;">Joined</th>
          <th style="padding: 10px; text-align: right;">Last Active</th>
        </tr>
      </thead>
      <tbody>
        @foreach($users as $u)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 10px;">{{ $u->name }}</td>
          <td style="padding: 10px; font-size: 12px;">{{ $u->email }}</td>
          <td style="padding: 10px; font-size: 12px;">{{ $u->phone ?? '-' }}</td>
          <td style="padding: 10px; text-align: center;">
            @if($u->is_kyc_verified)<span style="color: var(--success);">✓ Verified</span>
            @else<span style="color: var(--warning);">Pending</span>@endif
          </td>
          <td style="padding: 10px; text-align: right;">{{ number_format($u->balance_usc ?? 0) }} USC</td>
          <td style="padding: 10px; text-align: center;">{{ $u->total_trades }}</td>
          <td style="padding: 10px; text-align: center; color: var(--gold);">{{ $u->open_trades }}</td>
          <td style="padding: 10px; text-align: right; font-size: 11px;">{{ \Carbon\Carbon::parse($u->created_at)->format('M j, Y') }}</td>
          <td style="padding: 10px; text-align: right; font-size: 11px; color: var(--text-secondary);">{{ $u->last_login_at ? \Carbon\Carbon::parse($u->last_login_at)->diffForHumans() : 'Never' }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endsection
