<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SignalJournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SignalJournalController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'event_type' => $request->get('event_type'),
            'signal_id' => $request->get('signal_id'),
            'outcome' => $request->get('outcome'),
            'from' => $request->get('from'),
            'to' => $request->get('to'),
        ];
        
        $entries = SignalJournalService::getEntries($filters, 200);
        $stats = SignalJournalService::getStats(24);
        
        // Decode JSON for view
        $entries = array_map(function ($e) {
            $e->indicators_snapshot = $e->indicators_snapshot ? json_decode($e->indicators_snapshot, true) : null;
            $e->patterns_matched = $e->patterns_matched ? json_decode($e->patterns_matched, true) : null;
            $e->reasoning = $e->reasoning ? json_decode($e->reasoning, true) : null;
            $e->metadata = $e->metadata ? json_decode($e->metadata, true) : null;
            return $e;
        }, $entries);
        
        return view('app.admin.signal-journal.index', compact('entries', 'stats', 'filters'));
    }
    
    public function show($id)
    {
        $entry = DB::table('aurum_signal_journal')->find($id);
        if (!$entry) return back()->withErrors(['error' => 'Entry not found']);
        
        $entry->indicators_snapshot = $entry->indicators_snapshot ? json_decode($entry->indicators_snapshot, true) : null;
        $entry->patterns_matched = $entry->patterns_matched ? json_decode($entry->patterns_matched, true) : null;
        $entry->reasoning = $entry->reasoning ? json_decode($entry->reasoning, true) : null;
        $entry->metadata = $entry->metadata ? json_decode($entry->metadata, true) : null;
        
        // Get related entries (same signal)
        $related = [];
        if ($entry->signal_id) {
            $related = DB::table('aurum_signal_journal')
                ->where('signal_id', $entry->signal_id)
                ->where('id', '!=', $id)
                ->orderBy('event_time', 'asc')
                ->get();
        }
        
        return view('app.admin.signal-journal.show', compact('entry', 'related'));
    }
}
