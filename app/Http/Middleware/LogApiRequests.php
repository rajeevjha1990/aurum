<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class LogApiRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);
        
        // Count DB queries
        DB::enableQueryLog();
        $startQueryCount = count(DB::getQueryLog());
        
        $response = $next($request);
        
        $endTime = microtime(true);
        $responseTime = (int) round(($endTime - $startTime) * 1000);
        $queryCount = count(DB::getQueryLog()) - $startQueryCount;
        $memoryUsed = (int) round((memory_get_usage(true) - $startMemory) / 1024);
        
        // Only log slow requests OR errors OR specific endpoints
        $shouldLog = $response->getStatusCode() >= 400 || $responseTime > 50;
        
        if ($shouldLog) {
            try {
                $errorMessage = null;
                if ($response->getStatusCode() >= 500) {
                    $content = $response->getContent();
                    if (strlen($content) < 1000) {
                        $errorMessage = strip_tags($content);
                    }
                }
                
                DB::table('aurum_api_logs')->insert([
                    'method' => $request->method(),
                    'endpoint' => substr($request->path(), 0, 255),
                    'user_id' => \Auth::guard('aurum')->id(),
                    'ip_address' => $request->ip(),
                    'status_code' => $response->getStatusCode(),
                    'response_time_ms' => $responseTime,
                    'db_query_count' => $queryCount,
                    'memory_used_kb' => $memoryUsed,
                    'error_message' => $errorMessage ? substr($errorMessage, 0, 500) : null,
                    'created_at' => now(),
                ]);
            } catch (\Exception $e) {
                // Silently fail · don't break the request
            }
        }
        
        DB::disableQueryLog();
        
        return $response;
    }
}
