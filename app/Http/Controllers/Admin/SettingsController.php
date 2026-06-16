<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class SettingsController extends Controller
{
    public function index()
    {
        $allSettings = SettingsService::getAll();
        
        // Group by category
        $grouped = [];
        foreach ($allSettings as $s) {
            $grouped[$s->group][] = $s;
        }
        
        return view('app.admin.settings.index', compact('grouped'));
    }
    
    public function update(Request $request)
    {
        $validated = $request->validate([
            'settings' => 'required|array',
        ]);
        
        $updated = 0;
        foreach ($validated['settings'] as $key => $value) {
            // Get existing to preserve type/group
            $existing = DB::table('aurum_settings')->where('key', $key)->first();
            if (!$existing) continue;
            
            // Type-specific cleanup
            if ($existing->type === 'boolean') {
                $value = $value ? '1' : '0';
            }
            
            DB::table('aurum_settings')->where('key', $key)->update([
                'value' => (string)$value,
                'updated_at' => now(),
            ]);
            
            Cache::forget("setting_{$key}");
            $updated++;
        }
        
        return back()->with('success', "Updated {$updated} settings");
    }
}
