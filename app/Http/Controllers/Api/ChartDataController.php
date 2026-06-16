<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChartDataController extends Controller
{
    public function ohlc(Request $request)
    {
        if (!\Auth::guard('aurum')->id()) return response()->json(['error' => 'Unauthorized'], 401);
        
        $minutes = (int)$request->get('minutes', 60);
        $interval = (int)$request->get('interval', 1); // minutes per candle
        
        // Get raw ticks
        $ticks = DB::table('aurum_mt5_ticks')
            ->where('received_at', '>=', now()->subMinutes($minutes))
            ->select('received_at', 'bid', 'ask')
            ->orderBy('id')
            ->get();
        
        // Group into N-minute candles
        $buckets = [];
        foreach ($ticks as $tick) {
            $ts = strtotime($tick->received_at);
            // Round down to nearest interval
            $bucketTs = $ts - ($ts % ($interval * 60));
            $bucketKey = date('Y-m-d H:i:00', $bucketTs);
            
            if (!isset($buckets[$bucketKey])) {
                $buckets[$bucketKey] = [
                    'time' => $bucketKey,
                    'open' => (float)$tick->ask,
                    'high' => (float)$tick->ask,
                    'low' => (float)$tick->bid,
                    'close' => (float)$tick->bid,
                ];
            }
            $buckets[$bucketKey]['high'] = max($buckets[$bucketKey]['high'], (float)$tick->ask);
            $buckets[$bucketKey]['low'] = min($buckets[$bucketKey]['low'], (float)$tick->bid);
            $buckets[$bucketKey]['close'] = (float)$tick->bid;
        }
        
        return response()->json([
            'candles' => array_values($buckets),
        ]);
    }
}
