<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ErrorLogController extends Controller
{
    public function index(Request $request)
    {
        $source = $request->get('source', 'api');
        $severity = $request->get('severity');
        $endpoint = $request->get('endpoint');
        $hours = (int)$request->get('hours', 24);
        
        // API Errors (from aurum_api_logs)
        $apiErrorsQuery = DB::table('aurum_api_logs')
            ->where('aurum_api_logs.status_code', '>=', 400)
            ->where('aurum_api_logs.created_at', '>=', now()->subHours($hours))
            ->leftJoin('aurum_users', 'aurum_api_logs.user_id', '=', 'aurum_users.id')
            ->select('aurum_api_logs.*', 'aurum_users.name as user_name')
            ->orderBy('aurum_api_logs.id', 'desc');
        
        if ($endpoint) $apiErrorsQuery->where('aurum_api_logs.endpoint', 'like', "%{$endpoint}%");
        if ($severity === '5xx') $apiErrorsQuery->where('aurum_api_logs.status_code', '>=', 500);
        if ($severity === '4xx') $apiErrorsQuery->whereBetween('aurum_api_logs.status_code', [400, 499]);
        
        $apiErrors = $apiErrorsQuery->limit(100)->get();
        
        // PHP Laravel errors (from log files)
        $phpErrors = $this->getPhpErrors($hours);
        
        // System alerts (auto-triggered)
        $alerts = DB::table('aurum_system_alerts')
            ->where('created_at', '>=', now()->subHours($hours))
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get();
        
        // Stats
        $stats = [
            'total_errors_24h' => DB::table('aurum_api_logs')
                ->where('aurum_api_logs.status_code', '>=', 400)
                ->where('aurum_api_logs.created_at', '>=', now()->subDay())
                ->count(),
            'errors_5xx_24h' => DB::table('aurum_api_logs')
                ->where('aurum_api_logs.status_code', '>=', 500)
                ->where('aurum_api_logs.created_at', '>=', now()->subDay())
                ->count(),
            'errors_4xx_24h' => DB::table('aurum_api_logs')
                ->whereBetween('aurum_api_logs.status_code', [400, 499])
                ->where('aurum_api_logs.created_at', '>=', now()->subDay())
                ->count(),
            'unresolved_alerts' => DB::table('aurum_system_alerts')->where('is_resolved', 0)->count(),
            'php_errors_today' => count($phpErrors),
        ];
        
        // Top error endpoints
        $topErrorEndpoints = DB::table('aurum_api_logs')
            ->where('aurum_api_logs.status_code', '>=', 400)
            ->where('aurum_api_logs.created_at', '>=', now()->subDay())
            ->select('endpoint', 'method', DB::raw('COUNT(*) as count'), DB::raw('MAX(status_code) as max_status'))
            ->groupBy('endpoint', 'method')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();
        
        return view('app.admin.error-logs.index', compact(
            'apiErrors', 'phpErrors', 'alerts', 'stats', 'topErrorEndpoints',
            'source', 'severity', 'endpoint', 'hours'
        ));
    }
    
    public function show($id)
    {
        $error = DB::table('aurum_api_logs')
            ->leftJoin('aurum_users', 'aurum_api_logs.user_id', '=', 'aurum_users.id')
            ->select('aurum_api_logs.*', 'aurum_users.name as user_name', 'aurum_users.email as user_email')
            ->where('aurum_api_logs.id', $id)
            ->first();
        
        if (!$error) return back()->withErrors(['error' => 'Not found']);
        
        // Find related errors (same endpoint within 1 hour)
        $related = DB::table('aurum_api_logs')
            ->where('endpoint', $error->endpoint)
            ->where('id', '!=', $id)
            ->where('created_at', '>=', \Carbon\Carbon::parse($error->created_at)->subHour())
            ->where('created_at', '<=', \Carbon\Carbon::parse($error->created_at)->addHour())
            ->orderBy('id', 'desc')
            ->limit(20)
            ->get();
        
        return view('app.admin.error-logs.show', compact('error', 'related'));
    }
    
    public function clearLogs(Request $request)
    {
        $days = (int)$request->get('days', 30);
        $deleted = DB::table('aurum_api_logs')
            ->where('created_at', '<', now()->subDays($days))
            ->delete();
        return back()->with('success', "Deleted $deleted old log entries");
    }
    
    private function getPhpErrors(int $hours): array
    {
        $errors = [];
        $logFile = storage_path('logs/laravel-' . now()->format('Y-m-d') . '.log');
        
        if (!File::exists($logFile)) return [];
        
        try {
            $content = File::get($logFile);
            $lines = explode("\n", $content);
            
            $cutoff = now()->subHours($hours);
            
            foreach ($lines as $line) {
                if (preg_match('/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\].*?\.(ERROR|CRITICAL|EMERGENCY|ALERT): (.+)/', $line, $matches)) {
                    $time = \Carbon\Carbon::parse($matches[1]);
                    if ($time->lt($cutoff)) continue;
                    
                    $errors[] = [
                        'time' => $matches[1],
                        'level' => $matches[2],
                        'message' => substr($matches[3], 0, 300),
                        'time_diff' => $time->diffForHumans(),
                    ];
                }
            }
            
            return array_reverse(array_slice($errors, -50));
        } catch (\Exception $e) {
            return [];
        }
    }
}
