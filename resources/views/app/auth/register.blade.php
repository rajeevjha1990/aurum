@extends('app.layouts.app')

@section('title', 'Register · Aurum Trade')

@section('content')
<div class="form-container">
  <h1 class="form-title">Create account</h1>
  <p class="form-subtitle">Join Aurum Trade · Algorithmic gold trading</p>
  
  <form method="POST" action="{{ route('app.register.submit') }}">
    @csrf
    
    <div class="form-group">
      <label class="form-label" for="name">Full name</label>
      <input 
        type="text" 
        name="name" 
        id="name" 
        class="form-input @error('name') error @enderror"
        value="{{ old('name') }}"
        required
        autofocus
      >
    </div>
    
    <div class="form-group">
      <label class="form-label" for="email">Email address</label>
      <input 
        type="email" 
        name="email" 
        id="email" 
        class="form-input @error('email') error @enderror"
        value="{{ old('email') }}"
        autocomplete="email"
        required
      >
    </div>
    
    <div class="form-group">
      <label class="form-label" for="phone">Phone (optional)</label>
      <input 
        type="tel" 
        name="phone" 
        id="phone" 
        class="form-input @error('phone') error @enderror"
        value="{{ old('phone') }}"
        autocomplete="tel"
        placeholder="+91 9876543210"
      >
    </div>
    <div class="form-group">
      <label class="form-label" for="referral_code">Referral Code (optional)</label>
      <input
        type="text"
        name="referral_code"
        id="referral_code"
        class="form-input"
        value="{{ old('referral_code', session('referral_code', request('ref'))) }}"
        placeholder="If someone referred you (e.g. AUR12345)"
        style="text-transform: uppercase;"
      >
      <small style="color: var(--text-muted); font-size: 11px;">Get bonus from your referrer</small>
    </div>
    
    <div class="form-group">
      <label class="form-label" for="password">Password (min 8 chars)</label>
      <input 
        type="password" 
        name="password" 
        id="password" 
        class="form-input @error('password') error @enderror"
        autocomplete="new-password"
        required
      >
    </div>
    
    <div class="form-group">
      <label class="form-label" for="password_confirmation">Confirm password</label>
      <input 
        type="password" 
        name="password_confirmation" 
        id="password_confirmation" 
        class="form-input"
        autocomplete="new-password"
        required
      >
    </div>
    
    <div class="form-group">
      <label style="display: flex; align-items: start; gap: 10px; font-size: 13px; color: var(--text-secondary); cursor: pointer;">
        <input type="checkbox" name="terms" required style="margin-top: 2px; accent-color: var(--gold);">
        <span>I agree to <a href="https://aurumtrade.io/terms" target="_blank">Terms</a>, <a href="https://aurumtrade.io/privacy" target="_blank">Privacy Policy</a>, and <a href="https://aurumtrade.io/disclaimer" target="_blank">Risk Disclaimer</a>.</span>
      </label>
    </div>
    
    <button type="submit" class="form-button">Create account →</button>
    
    <div class="form-footer">
      Already have an account? <a href="{{ route('app.login') }}">Sign in</a>
    </div>
  </form>
</div>
@endsection
