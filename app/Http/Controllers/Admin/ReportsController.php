<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportsController extends Controller
{
    public function index(Request $request, ReportsService $service)
    {
        $from = $request->get('from', now()->subDays(30)->toDateString());
        $to = $request->get('to', now()->toDateString());
        
        $overview = $service->getPlatformOverview($from, $to);
        $dailyVolume = $service->getDailyVolume(30);
        
        return view('app.admin.reports.index', compact('overview', 'dailyVolume', 'from', 'to'));
    }
    
    public function exportTickets(Request $request)
    {
        $from = $request->get('from', now()->subYear()->toDateString());
        $to = $request->get('to', now()->toDateString());
        
        $tickets = DB::table('aurum_support_tickets')
            ->leftJoin('aurum_users', 'aurum_support_tickets.aurum_user_id', '=', 'aurum_users.id')
            ->select('aurum_support_tickets.*', 'aurum_users.name as user_name', 'aurum_users.email as user_email')
            ->whereBetween('aurum_support_tickets.created_at', [$from, $to])
            ->get();
        
        $csv = "Reference,User,Email,Subject,Category,Priority,Status,Created,Resolved\n";
        foreach ($tickets as $t) {
            $csv .= sprintf("%s,%s,%s,\"%s\",%s,%s,%s,%s,%s\n",
                $t->reference, $t->user_name, $t->user_email,
                str_replace('"', '""', $t->subject),
                $t->category, $t->priority, $t->status,
                $t->created_at, $t->resolved_at ?? ''
            );
        }
        
        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="tickets_' . $from . '_to_' . $to . '.csv"');
    }
    
    public function exportTrades(Request $request)
    {
        $from = $request->get('from', now()->subMonth()->toDateString());
        $to = $request->get('to', now()->toDateString());
        
        $trades = DB::table('aurum_virtual_trades')
            ->leftJoin('aurum_users', 'aurum_virtual_trades.aurum_user_id', '=', 'aurum_users.id')
            ->select('aurum_virtual_trades.*', 'aurum_users.name as user_name')
            ->whereBetween('aurum_virtual_trades.created_at', [$from, $to])
            ->orderBy('aurum_virtual_trades.id', 'desc')
            ->get();
        
        $csv = "Reference,User,Type,Symbol,Lot,Entry,Exit,P&L (USC),Fee (USC),Net P&L (USC),Status,MT5 Ticket,Magic,Opened,Closed\n";
        foreach ($trades as $t) {
            $csv .= sprintf("%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s\n",
                $t->reference, $t->user_name,
                strtoupper($t->trade_type), $t->symbol, $t->lot_size,
                $t->entry_price, $t->exit_price ?? '',
                $t->pnl_usc, $t->fee_usc, $t->net_pnl_usc,
                $t->status, $t->mt5_ticket ?? '', $t->magic_number,
                $t->opened_at, $t->closed_at ?? ''
            );
        }
        
        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="trades_' . $from . '_to_' . $to . '.csv"');
    }
    
    public function exportTDS(Request $request)
    {
        $fy = $request->get('fy', '2025-2026');
        
        $records = DB::table('aurum_tds_calculations')
            ->leftJoin('aurum_users', 'aurum_tds_calculations.aurum_user_id', '=', 'aurum_users.id')
            ->select('aurum_tds_calculations.*', 'aurum_users.name as user_name', 'aurum_users.email as user_email')
            ->where('financial_year', $fy)
            ->get();
        
        $csv = "Reference,User,Email,PAN,Base Amount (USC),TDS %,TDS (USC),Net (USC),FY,Quarter,Status,Challan,Created\n";
        foreach ($records as $r) {
            $csv .= sprintf("%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s\n",
                $r->reference, $r->user_name, $r->user_email,
                $r->pan_number ?? 'NO PAN',
                $r->base_amount_usc, $r->tds_percent,
                $r->tds_amount_usc, $r->net_amount_usc,
                $r->financial_year, $r->quarter,
                $r->status, $r->challan_number ?? '',
                $r->created_at
            );
        }
        
        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="tds_' . $fy . '.csv"');
    }
}
