@extends('app.layouts.app')

@section('title', 'Sign in · Aurum Trade')

@section('content')
<div class="form-container">
  <h1 class="form-title">Sign in</h1>
  <p class="form-subtitle">Access your Aurum Trade account</p>
  
  <form method="POST" action="{{ route('app.login.submit') }}">
    @csrf
    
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
        autofocus
      >
    </div>
    
    <div class="form-group">
      <label class="form-label" for="password">Password</label>
      <input 
        type="password" 
        name="password" 
        id="password" 
        class="form-input @error('password') error @enderror"
        autocomplete="current-password"
        required
      >
    </div>
    
    <button type="submit" class="form-button">Sign in →</button>
    
    <div class="form-footer">
      Don't have an account? <a href="{{ route('app.register') }}">Register</a>
    </div>
  </form>
</div>
@endsection
