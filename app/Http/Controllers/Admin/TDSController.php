<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Trading\TDSCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TDSController extends Controller
{
    public function index(TDSCalculator $tdsCalc)
    {
        $stats = $tdsCalc->getStats();
        $quarterlySummary = $tdsCalc->getQuarterlySummary();
        
        $records = DB::table('aurum_tds_calculations')
            ->leftJoin('aurum_users', 'aurum_tds_calculations.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_tds_calculations.*',
                'aurum_users.name as user_name',
                'aurum_users.email as user_email'
            )
            ->orderBy('aurum_tds_calculations.id', 'desc')
            ->limit(100)
            ->get();
        
        return view('app.admin.tds.index', compact('stats', 'quarterlySummary', 'records'));
    }
    
    public function show($id)
    {
        $record = DB::table('aurum_tds_calculations')
            ->leftJoin('aurum_users', 'aurum_tds_calculations.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_tds_calculations.*',
                'aurum_users.name as user_name',
                'aurum_users.email as user_email'
            )
            ->where('aurum_tds_calculations.id', $id)
            ->first();
        
        if (!$record) {
            return redirect()->route('app.admin.tds')->withErrors(['error' => 'Record not found']);
        }
        
        return view('app.admin.tds.show', compact('record'));
    }
    
    public function markPaid(Request $request, $id, TDSCalculator $tdsCalc)
    {
        $validated = $request->validate([
            'challan_number' => 'required|string|max:50',
            'notes' => 'nullable|string|max:500',
        ]);
        
        $success = $tdsCalc->markPaid($id, $validated['challan_number'], $validated['notes']);
        
        if (!$success) {
            return back()->withErrors(['error' => 'Failed to mark paid']);
        }
        
        return back()->with('success', 'TDS marked as paid · Challan: ' . $validated['challan_number']);
    }
    
    /**
     * Create test TDS record (for demo)
     */
    public function createTest(Request $request, TDSCalculator $tdsCalc)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:aurum_users,id',
            'amount_usdt' => 'required|numeric|min:0.01',
        ]);
        
        $user = DB::table('aurum_users')->find($validated['user_id']);
        $kyc = DB::table('aurum_kyc_submissions')
            ->where('aurum_user_id', $validated['user_id'])
            ->where('status', 'approved')
            ->latest('id')
            ->first();
        
        $panNumber = $kyc ? $kyc->pan_number : null;
        $amountUsc = (int)round($validated['amount_usdt'] * 100);
        
        $result = $tdsCalc->recordTDS($validated['user_id'], 0, $amountUsc, $panNumber);
        
        return back()->with('success', 
            "TDS calculated for {$user->name} · " .
            "Withdraw \${$result['base_amount_usdt']} · " .
            "TDS \${$result['tds_amount_usdt']} ({$result['tds_percent']}%) · " .
            "Net \${$result['net_amount_usdt']}"
        );
    }
}
