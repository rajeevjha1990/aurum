@extends('app.layouts.authenticated')
@section('title', 'Trade Manager')
@section('page-title', 'Trade Manager')

@section('content')
<div style="padding:20px;">

    @if(session('success'))
        <div style="background:#16331f;color:#7ee8a0;padding:12px 16px;border-radius:8px;margin-bottom:16px;">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div style="background:#3a1a1a;color:#ff9b9b;padding:12px 16px;border-radius:8px;margin-bottom:16px;">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Stat boxes --}}
    <div style="display:flex;gap:14px;margin-bottom:24px;flex-wrap:wrap;">
        <div style="flex:1;min-width:130px;background:#1a1a1a;border:1px solid #2a2a2a;border-radius:10px;padding:16px;">
            <div style="color:#888;font-size:12px;text-transform:uppercase;">Pending</div>
            <div style="color:#e8b860;font-size:28px;font-weight:700;">{{ $stats['pending'] }}</div>
        </div>
        <div style="flex:1;min-width:130px;background:#1a1a1a;border:1px solid #2a2a2a;border-radius:10px;padding:16px;">
            <div style="color:#888;font-size:12px;text-transform:uppercase;">Trade-Layak</div>
            <div style="color:#7ee8a0;font-size:28px;font-weight:700;">{{ $stats['layak'] }}</div>
        </div>
        <div style="flex:1;min-width:130px;background:#1a1a1a;border:1px solid #2a2a2a;border-radius:10px;padding:16px;">
            <div style="color:#888;font-size:12px;text-transform:uppercase;">Avoid</div>
            <div style="color:#ff9b9b;font-size:28px;font-weight:700;">{{ $stats['avoid'] }}</div>
        </div>
        <div style="flex:1;min-width:130px;background:#1a1a1a;border:1px solid #2a2a2a;border-radius:10px;padding:16px;">
            <div style="color:#888;font-size:12px;text-transform:uppercase;">Anubhav-Kam</div>
            <div style="color:#888;font-size:28px;font-weight:700;">{{ $stats['no_data'] }}</div>
        </div>
    </div>

    {{-- Position size setting --}}
    <div style="background:#1a1a1a;border:1px solid #2a2a2a;border-radius:10px;padding:16px;margin-bottom:24px;">
        <form method="POST" action="{{ route('app.admin.trade-manager.settings') }}"
              style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            @csrf
            <label style="color:#888;font-size:13px;">Position size (lot):</label>
            <input type="number" name="lot_size" step="0.01" min="0.01"
                   value="{{ $lotSize ?? '0.01' }}"
                   style="background:#111;color:#e8e8e8;border:1px solid #2a2a2a;border-radius:6px;padding:8px 10px;width:100px;font-size:13px;">
            <label style="color:#888;font-size:13px;margin-left:8px;">Max open trades:</label>
            <input type="number" name="max_open" step="1" min="1"
                   value="{{ $maxOpen ?? '1' }}"
                   style="background:#111;color:#e8e8e8;border:1px solid #2a2a2a;border-radius:6px;padding:8px 10px;width:80px;font-size:13px;">
            <button type="submit"
                style="background:#e8b860;color:#111;border:none;padding:8px 18px;border-radius:8px;font-weight:700;cursor:pointer;font-size:13px;">
                Save
            </button>
        </form>

        <div style="border-top:1px solid #2a2a2a;margin-top:14px;padding-top:14px;display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            <span style="color:#888;font-size:13px;">Auto-trade:</span>
            <span style="color:{{ $autoTrade ? '#7ee8a0' : '#888' }};font-size:13px;font-weight:700;">
                {{ $autoTrade ? 'ON — naya signal apne-aap trade hoga' : 'OFF — signal manually bhejna hoga' }}
            </span>
            <form method="POST" action="{{ route('app.admin.trade-manager.auto-trade') }}"
                  @if(!$autoTrade) onsubmit="return confirm('Auto-trade ON karna hai? Naya signal apne-aap trade hoga.');" @endif
                  style="margin:0;">
                @csrf
                <input type="hidden" name="auto_trade" value="{{ $autoTrade ? '0' : '1' }}">
                <button type="submit"
                    style="background:transparent;color:{{ $autoTrade ? '#ff9b9b' : '#7ee8a0' }};border:1px solid {{ $autoTrade ? '#ff9b9b' : '#7ee8a0' }};padding:8px 18px;border-radius:8px;font-weight:700;cursor:pointer;font-size:13px;">
                    {{ $autoTrade ? 'OFF karo' : 'ON karo' }}
                </button>
            </form>
        </div>

        <div style="border-top:1px solid #2a2a2a;margin-top:14px;padding-top:14px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <span style="color:#888;font-size:13px;">Brain group-source:</span>
            @php $gm = ($groupMode ?? 'zone') === 'pattern' ? 'pattern' : 'zone'; @endphp
            <form method="POST" action="{{ route('app.admin.trade-manager.group-mode') }}" style="margin:0;">
                @csrf
                <input type="hidden" name="group_mode" value="zone">
                <button type="submit"
                    style="background:{{ $gm === 'zone' ? '#e8b860' : 'transparent' }};color:{{ $gm === 'zone' ? '#111' : '#888' }};border:1px solid {{ $gm === 'zone' ? '#e8b860' : '#2a2a2a' }};padding:8px 16px;border-radius:8px;font-weight:700;cursor:pointer;font-size:13px;">
                    Zone-wise
                </button>
            </form>
            <form method="POST" action="{{ route('app.admin.trade-manager.group-mode') }}" style="margin:0;">
                @csrf
                <input type="hidden" name="group_mode" value="pattern">
                <button type="submit"
                    style="background:{{ $gm === 'pattern' ? '#e8b860' : 'transparent' }};color:{{ $gm === 'pattern' ? '#111' : '#888' }};border:1px solid {{ $gm === 'pattern' ? '#e8b860' : '#2a2a2a' }};padding:8px 16px;border-radius:8px;font-weight:700;cursor:pointer;font-size:13px;">
                    Pattern-wise
                </button>
            </form>
            <span style="color:#666;font-size:11px;">{{ $gm === 'pattern' ? 'brain pattern_signature dekhta hai' : 'brain sub_category dekhta hai' }}</span>
        </div>

    </div>

    @if($pending->isEmpty())
        <div style="background:#1a1a1a;border:1px solid #2a2a2a;border-radius:10px;padding:40px;text-align:center;color:#888;">
            Abhi koi pending signal nahi hai.
        </div>
    @endif

    {{-- Signal cards --}}
    @foreach($pending as $sig)
        @php
            $b = $sig->brain;
            $vColor = $b['verdict'] === 'TRADE-LAYAK' ? '#7ee8a0'
                    : ($b['verdict'] === 'AVOID' ? '#ff9b9b' : '#e8b860');
        @endphp
        <div style="background:#1a1a1a;border:1px solid #2a2a2a;border-left:4px solid {{ $vColor }};border-radius:10px;padding:18px;margin-bottom:14px;">

            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">

                {{-- Left: signal detail --}}
                <div style="flex:2;min-width:280px;">
                    <div style="font-size:16px;color:#e8e8e8;font-weight:700;">
                        {{ $sig->signal_id }}
                        <span style="color:{{ $sig->direction === 'BUY' ? '#7ee8a0' : '#ff9b9b' }};">
                            {{ $sig->direction }}
                        </span>
                    </div>
                    <div style="color:#999;font-size:13px;margin-top:6px;line-height:1.7;">
                        Entry: <b style="color:#ddd;">{{ $sig->entry_price }}</b> &nbsp;|&nbsp;
                        SL: <b style="color:#ff9b9b;">{{ $sig->sl_price }}</b> &nbsp;|&nbsp;
                        TP: <b style="color:#7ee8a0;">{{ $sig->tp_price }}</b> &nbsp;|&nbsp;
                        RR: <b style="color:#ddd;">{{ $sig->rr_ratio }}</b><br>
                        Confidence: <b style="color:#ddd;">{{ round($sig->confidence * 100) }}%</b> &nbsp;|&nbsp;
                        Structure: <b style="color:#ddd;">{{ $sig->market_structure ?? '—' }}</b><br>
                        Group: <b style="color:#bbb;">{{ $sig->pattern_signature ?? '—' }}</b>
                    </div>
                </div>

                {{-- Middle: brain analysis --}}
                <div style="flex:2;min-width:260px;background:#141414;border-radius:8px;padding:12px;">
                    <div style="font-size:13px;font-weight:700;color:{{ $vColor }};">
                        BRAIN: {{ $b['verdict'] }}
                    </div>
                    <div style="color:#999;font-size:12px;margin-top:4px;">{{ $b['reason'] }}</div>
                    <div style="color:#888;font-size:12px;margin-top:8px;line-height:1.7;">
                        Group trades: <b style="color:#ccc;">{{ $b['trades_count'] }}</b>
                        @if($b['win_pct'] !== null)
                            &nbsp;|&nbsp; Win: <b style="color:#ccc;">{{ $b['win_pct'] }}%</b>
                        @endif
                        @if($b['mfe_low'] !== null)
                            <br>MFE range: <b style="color:#7ee8a0;">{{ $b['mfe_low'] }} – {{ $b['mfe_high'] }}</b>
                            &nbsp;|&nbsp; MAE range: <b style="color:#ff9b9b;">{{ $b['mae_low'] }} – {{ $b['mae_high'] }}</b>
                        @endif
                    </div>

                </div>

                {{-- Right: action --}}
                <div style="flex:1;min-width:160px;text-align:right;">
                    <form method="POST" action="{{ route('app.admin.trade-manager.send', $sig->id) }}">
                        @csrf
                        <button type="submit"
                            style="background:{{ $vColor }};color:#111;border:none;padding:10px 18px;border-radius:8px;font-weight:700;cursor:pointer;font-size:13px;">
                            Approval ke liye bhejo
                        </button>
                    </form>
                    <form method="POST" action="{{ route('app.admin.trade-manager.reject', $sig->id) }}"
                          onsubmit="return confirm('Is signal ko reject karna hai?');"
                          style="margin-top:8px;">
                        @csrf
                        <button type="submit"
                            style="background:transparent;color:#ff9b9b;border:1px solid #ff9b9b;padding:8px 18px;border-radius:8px;font-weight:700;cursor:pointer;font-size:13px;">
                            Reject
                        </button>
                    </form>
                    @if($b['verdict'] === 'AVOID')
                        <div style="color:#ff9b9b;font-size:11px;margin-top:6px;">Brain ne AVOID kaha — soch kar bhejo</div>
                    @endif
                </div>

            </div>
        </div>
    @endforeach

</div>
@endsection
