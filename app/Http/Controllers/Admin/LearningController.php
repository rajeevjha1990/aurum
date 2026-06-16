<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Trading\DailyLearningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LearningController extends Controller
{
    public function index()
    {
        $reports = DB::table('aurum_daily_learning')
            ->orderBy('learning_date', 'desc')
            ->limit(30)
            ->get();

        // JSON fields decode
        foreach ($reports as $r) {
            $r->setup_breakdown  = $r->setup_breakdown ? json_decode($r->setup_breakdown, true) : [];
            $r->pattern_movement = $r->pattern_movement ? json_decode($r->pattern_movement, true) : [];
            $r->suggestions      = $r->suggestions ? json_decode($r->suggestions, true) : [];
        }

        return view('app.admin.signal-learning.index', compact('reports'));
    }

    public function run(Request $request)
    {
        $date = $request->input('date'); // optional
        (new DailyLearningService())->generateForDate($date);

        return back()->with('success', 'Learning report generated' . ($date ? " for {$date}" : ' for today'));
    }
}