@extends('app.layouts.authenticated')

@section('title', 'Settings · Aurum Admin')
@section('page-title', 'System Settings')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>System Settings</h1>
  <p style="color: var(--text-secondary);">Configure platform parameters · P2P bounds · Fees · Limits</p>
</div>

<form method="POST" action="{{ route('app.admin.settings.update') }}">
  @csrf
  
  @foreach($grouped as $group => $settings)
  <div class="card" style="margin-bottom: 24px;">
    <h2 style="text-transform: capitalize;">{{ $group }} Settings</h2>
    <p style="color: var(--text-secondary); font-size: 13px;">{{ count($settings) }} settings in this group</p>
    
    <div style="margin-top: 20px;">
      @foreach($settings as $setting)
      <div style="margin-bottom: 20px; padding: 16px; background: var(--bg); border-radius: 8px;">
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 16px; align-items: center;">
          <div>
            <label style="color: var(--gold); font-weight: 500; font-family: 'Cormorant Garamond'; font-size: 18px;">
              {{ str_replace('_', ' ', ucfirst($setting->key)) }}
            </label>
            @if($setting->description)
            <p style="color: var(--text-secondary); font-size: 12px; margin-top: 4px;">{{ $setting->description }}</p>
            @endif
            <small style="color: var(--text-muted); font-size: 11px; font-family: monospace;">{{ $setting->key }} · {{ $setting->type }}</small>
          </div>
          <div>
            @if($setting->type === 'boolean')
              <select name="settings[{{ $setting->key }}]" class="form-input">
                <option value="1" {{ $setting->value === '1' ? 'selected' : '' }}>Enabled</option>
                <option value="0" {{ $setting->value === '0' ? 'selected' : '' }}>Disabled</option>
              </select>
            @elseif($setting->type === 'integer')
              <input type="number" name="settings[{{ $setting->key }}]" class="form-input" value="{{ $setting->value }}" step="1">
            @elseif($setting->type === 'decimal')
              <input type="number" name="settings[{{ $setting->key }}]" class="form-input" value="{{ $setting->value }}" step="0.01">
            @else
              <input type="text" name="settings[{{ $setting->key }}]" class="form-input" value="{{ $setting->value }}">
            @endif
          </div>
        </div>
      </div>
      @endforeach
    </div>
  </div>
  @endforeach
  
  <div style="text-align: right; margin-top: 24px;">
    <button type="submit" class="form-button" style="width: auto; padding: 14px 32px;">💾 Save All Settings</button>
  </div>
</form>

@if($grouped == [])
<div class="card" style="text-align: center; padding: 60px 20px;">
  <p>No settings configured yet</p>
</div>
@endif
@endsection
