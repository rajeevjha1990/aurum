@extends('app.layouts.authenticated')
@section('title', 'reputation · P2P')
@section('page-title', 'P2P reputation')
@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.p2p') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to P2P Dashboard</a>
  <h1 style="margin-top: 8px; text-transform: capitalize;">P2P reputation</h1>
</div>
<div class="card">
  <p style="color: var(--text-secondary); padding: 20px; text-align: center;">
    Full reputation listing page · Phase 16.5 enhancement<br>
    For now, view from main P2P Dashboard
  </p>
</div>
@endsection
