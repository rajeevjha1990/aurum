@extends('app.layouts.authenticated')
@section('title', 'New Ticket')
@section('page-title', 'New Support Ticket')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.user.tickets') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Tickets</a>
  <h1 style="margin-top: 8px;">Create Ticket</h1>
</div>

<div class="card">
  <form method="POST" action="{{ route('app.user.tickets.store') }}">
    @csrf
    
    <div class="form-group">
      <label class="form-label">Subject</label>
      <input type="text" name="subject" class="form-input" value="{{ old('subject') }}" required maxlength="300" placeholder="Brief description of your issue">
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
      <div class="form-group">
        <label class="form-label">Category</label>
        <select name="category" class="form-input" required>
          <option value="kyc">KYC Issue</option>
          <option value="wallet">Wallet Problem</option>
          <option value="trade">Trade Question</option>
          <option value="p2p">P2P Issue</option>
          <option value="deposit">Deposit</option>
          <option value="withdrawal">Withdrawal</option>
          <option value="technical">Technical Bug</option>
          <option value="account">Account Issue</option>
          <option value="compliance">Compliance</option>
          <option value="other" selected>Other</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Priority</label>
        <select name="priority" class="form-input" required>
          <option value="low">Low</option>
          <option value="medium" selected>Medium</option>
          <option value="high">High</option>
          <option value="urgent">Urgent</option>
        </select>
      </div>
    </div>
    
    <div class="form-group">
      <label class="form-label">Describe your issue</label>
      <textarea name="message" class="form-input" rows="8" maxlength="5000" required placeholder="Provide details · what happened · when · what you tried">{{ old('message') }}</textarea>
      <small style="color: var(--text-muted); font-size: 11px;">Max 5000 characters · be specific</small>
    </div>
    
    <button type="submit" class="form-button">Submit Ticket</button>
  </form>
</div>
@endsection
