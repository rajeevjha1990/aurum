@extends('app.layouts.authenticated')
@section('title', 'Journey Stats')
@section('page-title', 'Journey Stats')
@section('content')

<div style="margin-bottom: 24px;">
  <h1>🧭 Journey Direction Stats</h1>
  <p style="color: var(--text-secondary);">Per-pattern A (sahi direction) vs B (opposite) · ranges · B-heavy upar (Phase 6 analysis ke liye) · group_mode: {{ $mode }}</p>
</div>

<div style="overflow-x: auto;">
<table style="width: 100%; border-collapse: collapse; font-size: 13px;">
  <thead>
    <tr style="text-align: left; color: var(--text-secondary); border-bottom: 1px solid rgba(255,255,255,0.1);">
      <th style="padding: 10px;">Pattern</th>
      <th style="padding: 10px;">Tier/Status</th>
      <th style="padding: 10px;">A (sahi)</th>
      <th style="padding: 10px;">B (opposite)</th>
      <th style="padding: 10px;">Flat</th>
      <th style="padding: 10px;">A/B split</th>
      <th style="padding: 10px;">Jeet range (min–max)</th>
      <th style="padding: 10px;">Win%</th>
    </tr>
  </thead>
  <tbody>
    @foreach($rows as $r)
    <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
      <td style="padding: 10px; font-family: monospace; font-size: 12px;">{{ $r->pattern }}</td>
      <td style="padding: 10px; white-space: nowrap;">
        <span style="font-size: 11px;">{{ $r->tier }}</span>
        <span style="color: var(--text-secondary); font-size: 11px;">/ {{ $r->status }}</span>
      </td>
      <td style="padding: 10px; color: var(--success, #10b981);">{{ $r->a }}</td>
      <td style="padding: 10px; color: var(--danger, #ef4444);">{{ $r->b }}</td>
      <td style="padding: 10px; color: var(--text-secondary);">{{ $r->flat }}</td>
      <td style="padding: 10px; white-space: nowrap;">
        <span style="display:inline-block; width:80px; height:8px; background: var(--danger, #ef4444); border-radius:4px; overflow:hidden; vertical-align:middle;">
          <span style="display:block; height:100%; width:{{ $r->a_pct }}%; background: var(--success, #10b981);"></span>
        </span>
        <span style="font-size: 11px; color: var(--text-secondary);">A{{ $r->a_pct }}% / B{{ $r->b_pct }}%</span>
      </td>
      <td style="padding: 10px;">
        @if($r->jeet_min !== null)
          ${{ $r->jeet_min }} – ${{ $r->jeet_max }}
        @else
          <span style="color: var(--text-secondary);">—</span>
        @endif
      </td>
      <td style="padding: 10px;">@if($r->win_rate !== null){{ $r->win_rate }}%@else—@endif</td>
    </tr>
    @endforeach
  </tbody>
</table>
</div>

<p style="color: var(--text-secondary); font-size: 12px; margin-top: 16px;">
  ⚠️ Mixed (purana + naya) data. Final clean ke baad reliable honge. B-heavy patterns = price aksar opposite jaata — Phase 6 (opposite trade) analysis ke liye dekhne layak.
</p>

@endsection
