@extends('app.layouts.authenticated')
@section('title', 'User Management')
@section('page-title', 'User Management')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>All Users</h1>
    <p style="color: var(--text-secondary);">Manage users · Create agents/employees/admins</p>
  </div>
  <a href="{{ route('app.admin.users.create') }}" class="form-button" style="width: auto; padding: 10px 20px;">+ Create User</a>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-label">Total</div><div class="stat-value">{{ $stats['total'] }}</div></div>
  <div class="stat-card"><div class="stat-label">Users</div><div class="stat-value">{{ $stats['users'] }}</div></div>
  <div class="stat-card"><div class="stat-label">Agents</div><div class="stat-value" style="color: var(--gold);">{{ $stats['agents'] }}</div></div>
  <div class="stat-card"><div class="stat-label">Employees</div><div class="stat-value">{{ $stats['employees'] }}</div></div>
  <div class="stat-card"><div class="stat-label">Admins</div><div class="stat-value" style="color: var(--error);">{{ $stats['admins'] }}</div></div>
  <div class="stat-card"><div class="stat-label">KYC Verified</div><div class="stat-value" style="color: var(--success);">{{ $stats['kyc_verified'] }}</div></div>
</div>

<div class="card" style="margin-top: 24px;">
  <form method="GET" style="display: grid; grid-template-columns: 1fr 2fr auto; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">Role</label>
      <select name="role" class="form-input">
        <option value="all" {{ $role === 'all' ? 'selected' : '' }}>All</option>
        <option value="user" {{ $role === 'user' ? 'selected' : '' }}>User</option>
        <option value="agent" {{ $role === 'agent' ? 'selected' : '' }}>Agent</option>
        <option value="employee" {{ $role === 'employee' ? 'selected' : '' }}>Employee</option>
        <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Admin</option>
      </select>
    </div>
    <div>
      <label class="form-label">Search</label>
      <input type="text" name="search" class="form-input" value="{{ $search }}" placeholder="Name, email, phone, referral code">
    </div>
    <button type="submit" class="form-button" style="padding: 14px 20px;">Filter</button>
  </form>
</div>

<div class="card" style="margin-top: 24px;">
  <h2>Users ({{ $users->count() }})</h2>
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">Name</th>
          <th style="padding: 8px; text-align: left;">Email</th>
          <th style="padding: 8px; text-align: center;">Role</th>
          <th style="padding: 8px; text-align: center;">KYC</th>
          <th style="padding: 8px; text-align: center;">Status</th>
          <th style="padding: 8px; text-align: left;">Referral</th>
          <th style="padding: 8px; text-align: right;">Wallet</th>
          <th style="padding: 8px; text-align: right;">Joined</th>
          <th style="padding: 8px; text-align: center;">View</th>
        </tr>
      </thead>
      <tbody>
        @foreach($users as $u)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 8px;">{{ $u->name }}</td>
          <td style="padding: 8px;">{{ $u->email }}</td>
          <td style="padding: 8px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 4px; font-size: 10px; background: {{ $u->role === 'admin' ? 'rgba(239,68,68,0.15)' : ($u->role === 'agent' ? 'rgba(212,160,67,0.15)' : ($u->role === 'employee' ? 'rgba(99,102,241,0.15)' : 'rgba(107,114,128,0.15)')) }}; color: {{ $u->role === 'admin' ? 'var(--error)' : ($u->role === 'agent' ? 'var(--gold)' : 'var(--text)') }};">
              {{ strtoupper($u->role) }}
            </span>
          </td>
          <td style="padding: 8px; text-align: center;">{{ $u->is_kyc_verified ? '✓' : '⏳' }}</td>
          <td style="padding: 8px; text-align: center;">
            <span style="padding: 2px 6px; border-radius: 4px; font-size: 10px; background: {{ $u->status === 'active' ? 'rgba(16,185,129,0.15)' : 'rgba(245,158,11,0.15)' }}; color: {{ $u->status === 'active' ? 'var(--success)' : 'var(--warning)' }};">
              {{ strtoupper($u->status) }}
            </span>
          </td>
          <td style="padding: 8px; font-family: monospace; font-size: 10px;">{{ $u->referral_code }}</td>
          <td style="padding: 8px; text-align: right;">{{ number_format($u->balance_usc ?? 0) }} USC</td>
          <td style="padding: 8px; text-align: right; font-size: 11px;">{{ \Carbon\Carbon::parse($u->created_at)->format('M j, Y') }}</td>
          <td style="padding: 8px; text-align: center;">
            <a href="{{ route('app.admin.users.show', $u->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 3px 10px; border-radius: 4px; text-decoration: none; font-size: 10px;">View</a>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection
