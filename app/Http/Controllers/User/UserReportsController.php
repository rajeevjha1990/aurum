<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\ReportsService;
use Illuminate\Http\Request;

class UserReportsController extends Controller
{
    private function userId(): int
    {
        return \Auth::guard('aurum')->id() ?? 0;
    }
    
    public function index(Request $request, ReportsService $service)
    {
        $from = $request->get('from', now()->subDays(30)->toDateString());
        $to = $request->get('to', now()->toDateString());
        
        $pnl = $service->getUserPnlReport($this->userId(), $from, $to);
        
        return view('app.user.reports.index', compact('pnl', 'from', 'to'));
    }
    
    public function taxStatement(Request $request, ReportsService $service)
    {
        $fy = $request->get('fy', '2025-2026');
        $statement = $service->getTaxStatement($this->userId(), $fy);
        
        return view('app.user.reports.tax', compact('statement', 'fy'));
    }
    
    public function exportTrades(Request $request, ReportsService $service)
    {
        $from = $request->get('from', now()->subMonth()->toDateString());
        $to = $request->get('to', now()->toDateString());
        
        $csv = $service->exportTradesCsv($this->userId(), $from, $to);
        
        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="my_trades_' . $from . '_to_' . $to . '.csv"');
    }
}
