@extends('app.layouts.authenticated')
@section('title', 'Create User')
@section('page-title', 'Create New User')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.users') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Users</a>
  <h1 style="margin-top: 8px;">Create New User</h1>
  <p style="color: var(--text-secondary);">Create agent, employee, or admin account</p>
</div>

<div class="card" style="max-width: 600px;">
  <form method="POST" action="{{ route('app.admin.users.store') }}">
    @csrf
    
    <div class="form-group">
      <label class="form-label">Full Name</label>
      <input type="text" name="name" class="form-input" value="{{ old('name') }}" required>
    </div>
    
    <div class="form-group">
      <label class="form-label">Email</label>
      <input type="email" name="email" class="form-input" value="{{ old('email') }}" required>
    </div>
    
    <div class="form-group">
      <label class="form-label">Phone (optional)</label>
      <input type="text" name="phone" class="form-input" value="{{ old('phone') }}" placeholder="+91 XXXXX XXXXX">
    </div>
    
    <div class="form-group">
      <label class="form-label">Role</label>
      <select name="role" class="form-input" required>
        <option value="agent" {{ old('role') === 'agent' ? 'selected' : '' }}>Agent · Refer users & earn</option>
        <option value="employee" {{ old('role') === 'employee' ? 'selected' : '' }}>Employee · Internal staff</option>
        <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin · Full platform access</option>
      </select>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-input" minlength="8" required>
      </div>
      <div class="form-group">
        <label class="form-label">Confirm Password</label>
        <input type="password" name="password_confirmation" class="form-input" minlength="8" required>
      </div>
    </div>
    
    <label style="display: flex; gap: 8px; margin-bottom: 12px; padding: 12px; background: var(--bg); border-radius: 6px;">
      <input type="checkbox" name="auto_kyc_verify" value="1" checked>
      <span>Auto-verify KYC (no document submission needed)</span>
    </label>
    
    <button type="submit" class="form-button">Create User</button>
  </form>
</div>
@endsection
