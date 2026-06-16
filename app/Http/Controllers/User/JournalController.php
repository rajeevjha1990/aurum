<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JournalController extends Controller
{
    private function userId(): int
    {
        return \Auth::guard('aurum')->id() ?? 1;
    }
    
    public function index(Request $request)
    {
        $userId = $this->userId();
        $type = $request->get('type');
        $mood = $request->get('mood');
        
        $query = DB::table('aurum_trade_journal')
            ->leftJoin('aurum_virtual_trades', 'aurum_trade_journal.virtual_trade_id', '=', 'aurum_virtual_trades.id')
            ->where('aurum_trade_journal.aurum_user_id', $userId)
            ->select(
                'aurum_trade_journal.*',
                'aurum_virtual_trades.reference as trade_reference',
                'aurum_virtual_trades.trade_type',
                'aurum_virtual_trades.net_pnl_usc',
                'aurum_virtual_trades.entry_price',
                'aurum_virtual_trades.exit_price'
            )
            ->orderBy('aurum_trade_journal.is_pinned', 'desc')
            ->orderBy('aurum_trade_journal.id', 'desc');
        
        if ($type) $query->where('aurum_trade_journal.entry_type', $type);
        if ($mood) $query->where('aurum_trade_journal.mood', $mood);
        
        $entries = $query->limit(100)->get();
        
        // Stats
        $stats = [
            'total_entries' => DB::table('aurum_trade_journal')->where('aurum_user_id', $userId)->count(),
            'pre_trade' => DB::table('aurum_trade_journal')->where('aurum_user_id', $userId)->where('entry_type', 'pre_trade')->count(),
            'post_trade' => DB::table('aurum_trade_journal')->where('aurum_user_id', $userId)->where('entry_type', 'post_trade')->count(),
            'reflections' => DB::table('aurum_trade_journal')->where('aurum_user_id', $userId)->where('entry_type', 'reflection')->count(),
            'pinned' => DB::table('aurum_trade_journal')->where('aurum_user_id', $userId)->where('is_pinned', 1)->count(),
        ];
        
        // Recent closed trades · for linking entries
        $recentTrades = DB::table('aurum_virtual_trades')
            ->where('aurum_user_id', $userId)
            ->whereIn('status', ['closed_tp', 'closed_sl', 'closed_manual'])
            ->orderBy('closed_at', 'desc')
            ->limit(20)
            ->get();
        
        return view('app.user.journal.index', compact('entries', 'stats', 'recentTrades', 'type', 'mood'));
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'entry_type' => 'required|in:pre_trade,post_trade,reflection,note',
            'title' => 'required|string|max:200',
            'content' => 'required|string|max:5000',
            'mood' => 'required|in:confident,cautious,fearful,greedy,neutral,frustrated,euphoric',
            'virtual_trade_id' => 'nullable|integer',
            'tags' => 'nullable|string',
            'rating' => 'nullable|integer|min:1|max:5',
        ]);
        
        $userId = $this->userId();
        
        $tagsArray = $validated['tags'] ? array_map('trim', explode(',', $validated['tags'])) : null;
        
        DB::table('aurum_trade_journal')->insert([
            'aurum_user_id' => $userId,
            'virtual_trade_id' => $validated['virtual_trade_id'] ?? null,
            'entry_type' => $validated['entry_type'],
            'title' => $validated['title'],
            'content' => $validated['content'],
            'mood' => $validated['mood'],
            'tags' => $tagsArray ? json_encode($tagsArray) : null,
            'rating' => $validated['rating'] ?? null,
            'is_pinned' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        return back()->with('success', 'Journal entry added');
    }
    
    public function togglePin($id)
    {
        $userId = $this->userId();
        $entry = DB::table('aurum_trade_journal')->where('id', $id)->where('aurum_user_id', $userId)->first();
        if (!$entry) return back()->withErrors(['error' => 'Not found']);
        
        DB::table('aurum_trade_journal')->where('id', $id)->update([
            'is_pinned' => !$entry->is_pinned,
            'updated_at' => now(),
        ]);
        
        return back()->with('success', $entry->is_pinned ? 'Unpinned' : 'Pinned');
    }
    
    public function delete($id)
    {
        $userId = $this->userId();
        DB::table('aurum_trade_journal')->where('id', $id)->where('aurum_user_id', $userId)->delete();
        return back()->with('success', 'Entry deleted');
    }
}
