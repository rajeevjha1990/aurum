<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Trading\FeeCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeesController extends Controller
{
    public function index(FeeCalculator $calc)
    {
        $stats = $calc->getStats();
        
        $recentFees = DB::table('aurum_fees')
            ->leftJoin('aurum_users', 'aurum_fees.aurum_user_id', '=', 'aurum_users.id')
            ->select('aurum_fees.*', 'aurum_users.name as user_name', 'aurum_users.email as user_email')
            ->orderBy('aurum_fees.id', 'desc')
            ->limit(50)
            ->get();
        
        return view('app.admin.fees.index', compact('stats', 'recentFees'));
    }
    
    public function commissions()
    {
        $stats = [
            'total' => DB::table('aurum_commissions')->sum('commission_usc'),
            'available' => DB::table('aurum_commissions')->where('status', 'available')->sum('commission_usc'),
            'paid_out' => DB::table('aurum_commissions')->where('status', 'paid_out')->sum('commission_usc'),
            'count' => DB::table('aurum_commissions')->count(),
            'agents_count' => DB::table('aurum_commissions')->distinct('agent_user_id')->count('agent_user_id'),
        ];
        
        $commissions = DB::table('aurum_commissions')
            ->leftJoin('aurum_users as agent', 'aurum_commissions.agent_user_id', '=', 'agent.id')
            ->leftJoin('aurum_users as referred', 'aurum_commissions.referred_user_id', '=', 'referred.id')
            ->select(
                'aurum_commissions.*',
                'agent.name as agent_name',
                'agent.email as agent_email',
                'referred.name as referred_name'
            )
            ->orderBy('aurum_commissions.id', 'desc')
            ->limit(100)
            ->get();
        
        return view('app.admin.fees.commissions', compact('stats', 'commissions'));
    }
}
