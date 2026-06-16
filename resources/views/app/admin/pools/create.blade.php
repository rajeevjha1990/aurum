@extends('app.layouts.authenticated')

@section('title', 'Create Pool · Aurum Admin')
@section('page-title', 'Create New Pool')

@section('content')
<div style="max-width: 600px; margin: 0 auto;">
  <div style="margin-bottom: 24px;">
    <a href="{{ route('app.admin.pools.index') }}" style="color: var(--text-secondary);">← Back to Pools</a>
  </div>

  <div class="card">
    <h2>Create New Pool</h2>
    <p style="color: var(--text-secondary); font-size: 13px; margin-bottom: 24px;">
      Family pool · Max 5 members · Owner can add/remove members
    </p>

    <form method="POST" action="{{ route('app.admin.pools.store') }}">
      @csrf
      
      <div class="form-group">
        <label class="form-label">Pool Name</label>
        <input type="text" name="name" class="form-input" placeholder="Family Pool 2026" required maxlength="100">
      </div>
      
      <div class="form-group">
        <label class="form-label">Owner</label>
        <select name="owner_user_id" class="form-input" required>
          <option value="">Select owner...</option>
          @foreach($users as $user)
            <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }}) · {{ $user->role }}</option>
          @endforeach
        </select>
        <small style="color: var(--text-muted); font-size: 12px;">Pool owner cannot be removed · only by closing pool</small>
      </div>
      
      <div class="form-group">
        <label class="form-label">Pool Type</label>
        <select name="type" class="form-input">
          <option value="family">Family (recommended · multiple users · pro-rata)</option>
          <option value="solo">Solo (single user)</option>
          <option value="partnership">Partnership (limited members)</option>
        </select>
      </div>
      
      <div class="form-group">
        <label class="form-label">Max Members (1-10)</label>
        <input type="number" name="max_users" class="form-input" value="5" min="1" max="10" required>
        <small style="color: var(--text-muted); font-size: 12px;">Recommended: 5 for family pool</small>
      </div>
      
      <button type="submit" class="form-button">Create Pool →</button>
    </form>
  </div>
</div>
@endsection
