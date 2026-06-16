@extends('app.layouts.authenticated')
@section('title', 'Trade Brain')
@section('page-title', 'Trade Brain')

@section('content')
<div style="padding:20px;">

    {{-- Stat boxes --}}
    <div style="display:flex;gap:14px;margin-bottom:24px;flex-wrap:wrap;">
        <div style="flex:1;min-width:130px;background:#1a1a1a;border:1px solid #2a2a2a;border-radius:10px;padding:16px;">
            <div style="color:#888;font-size:12px;text-transform:uppercase;">Khule Trade</div>
            <div style="color:#e8b860;font-size:28px;font-weight:700;">{{ $stats['open'] }}</div>
        </div>
        <div style="flex:1;min-width:130px;background:#1a1a1a;border:1px solid #2a2a2a;border-radius:10px;padding:16px;">
            <div style="color:#888;font-size:12px;text-transform:uppercase;">Brain Watching</div>
            <div style="color:#e8b860;font-size:28px;font-weight:700;">{{ $stats['watch'] }}</div>
        </div>
        <div style="flex:1;min-width:130px;background:#1a1a1a;border:1px solid #2a2a2a;border-radius:10px;padding:16px;">
            <div style="color:#888;font-size:12px;text-transform:uppercase;">Hold</div>
            <div style="color:#7a7a7a;font-size:28px;font-weight:700;">{{ $stats['hold'] }}</div>
        </div>
    </div>

    <div style="color:#666;font-size:12px;margin-bottom:14px;">
        Trade Brain har 15 second apne-aap chalta hai · ye page sirf dikhata hai
    </div>

    @if(count($trades) === 0)
        <div style="background:#1a1a1a;border:1px solid #2a2a2a;border-radius:10px;padding:40px;text-align:center;color:#888;">
            Abhi koi khula signal-trade nahi hai.
        </div>
    @endif

    @foreach($trades as $t)
        @php
            $sig = $t->signal;
            $pos = $t->pos;
            $mem = $t->mem;
            $act = $sig->brain_action ?? 'â€”';
            $aColor = in_array($act, ['REVERSAL'])      ? '#ff9b9b'
                    : (in_array($act, ['CHHOTI-JEET'])  ? '#e8b860'
                    : (in_array($act, ['BREAKOUT'])     ? '#7ee8a0'
                    : '#7a7a7a'));
            $pnl = (float) $pos->floating_pnl;
            $pnlColor = $pnl >= 0 ? '#7ee8a0' : '#ff9b9b';
        @endphp
        <div style="background:#1a1a1a;border:1px solid #2a2a2a;border-left:4px solid {{ $aColor }};border-radius:10px;padding:18px;margin-bottom:14px;">
            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;">

                {{-- Left: trade detail --}}
                <div style="flex:2;min-width:280px;">
                    <div style="font-size:16px;color:#e8e8e8;font-weight:700;">
                        {{ $sig->signal_id }}
                        <span style="color:{{ $sig->direction === 'BUY' ? '#7ee8a0' : '#ff9b9b' }};">{{ $sig->direction }}</span>
                        <span style="color:#666;font-size:12px;">· Ticket {{ $pos->mt5_ticket }}</span>
                    </div>
                    <div style="color:#999;font-size:13px;margin-top:6px;line-height:1.8;">
                        Open: <b style="color:#ddd;">{{ $pos->open_price }}</b> &nbsp;|&nbsp;
                        Now: <b style="color:#ddd;">{{ $pos->current_price }}</b> &nbsp;|&nbsp;
                        Floating PnL: <b style="color:{{ $pnlColor }};">${{ $pnl }}</b><br>
                        Group: <b style="color:#bbb;">{{ $sig->pattern_signature ?? 'â€”' }}</b><br>
                        Structure: <b style="color:#ddd;">{{ $sig->market_structure ?? 'â€”' }}</b>
                        @if($mem)
                            &nbsp;|&nbsp; Group trades: <b style="color:#ccc;">{{ $mem->trades_count }}</b>
                        @endif
                    </div>
                    @if($mem && $mem->mfe_high !== null)
                        <div style="color:#888;font-size:12px;margin-top:6px;">
                            Group MFE range: <b style="color:#7ee8a0;">{{ $mem->mfe_low }} â€“ {{ $mem->mfe_high }}</b>
                            &nbsp;|&nbsp; MAE range: <b style="color:#ff9b9b;">{{ $mem->mae_low }} â€“ {{ $mem->mae_high }}</b>
                        </div>
                    @endif
                </div>

                {{-- Right: brain decision --}}
                <div style="flex:1;min-width:240px;background:#141414;border-radius:8px;padding:14px;">
                    <div style="font-size:14px;font-weight:700;color:{{ $aColor }};">
                        BRAIN: {{ $act }}
                    </div>
                    <div style="color:#999;font-size:12px;margin-top:6px;line-height:1.6;">
                        {{ $sig->brain_note ?? 'Brain ne abhi tak nahi dekha' }}
                    </div>
                    @if($sig->brain_checked_at)
                        <div style="color:#666;font-size:11px;margin-top:8px;">
                            Aakhri check: {{ $sig->brain_checked_at }}
                        </div>
                    @endif
                </div>

            </div>
        </div>
    @endforeach

</div>
@endsection
