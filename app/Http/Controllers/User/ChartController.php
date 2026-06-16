<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChartController extends Controller
{
    public function index()
    {
        $userId = \Auth::guard('aurum')->id();
        
        $currentPrice = DB::table('aurum_mt5_ticks')->orderBy('id', 'desc')->first();
        $openTrades = DB::table('aurum_virtual_trades')
            ->where('aurum_user_id', $userId)
            ->where('status', 'open')
            ->get();
        
        return view('app.user.chart.index', compact('currentPrice', 'openTrades'));
    }
}
