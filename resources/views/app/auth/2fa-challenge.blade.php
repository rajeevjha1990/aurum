@extends('app.layouts.app')

@section('title', 'Two-Factor Authentication · Aurum Trade')

@section('content')
<div class="form-container">
  <h1 class="form-title">Verify identity</h1>
  <p class="form-subtitle">Enter the 6-digit code from your authenticator app</p>
  
  <form method="POST" action="{{ route('app.2fa.verify') }}">
    @csrf
    
    <div class="form-group">
      <label class="form-label" for="code">Authentication code</label>
      <input 
        type="text" 
        name="code" 
        id="code" 
        class="form-input @error('code') error @enderror"
        placeholder="000000"
        maxlength="10"
        required
        autofocus
        autocomplete="one-time-code"
        style="font-size: 22px; letter-spacing: 0.3em; text-align: center;"
      >
      <small style="color: var(--text-muted); font-size: 12px; margin-top: 6px; display: block;">
        Or enter a backup code (8 chars with hyphen)
      </small>
    </div>
    
    <button type="submit" class="form-button">Verify →</button>
    
    <div class="form-footer">
      <a href="{{ route('app.login') }}">Back to login</a>
    </div>
  </form>
</div>
@endsection
