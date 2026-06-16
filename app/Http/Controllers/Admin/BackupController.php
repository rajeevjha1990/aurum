<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackupService;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BackupController extends Controller
{
    public function index(BackupService $service)
    {
        $backups = $service->listBackups(50);
        $stats = $service->getStats();
        
        return view('app.admin.backups.index', compact('backups', 'stats'));
    }
    
    public function create(BackupService $service)
    {
        $userId = \Auth::guard('aurum')->id() ?? 1;
        $result = $service->createDatabaseBackup($userId, 'manual');
        
        if (!$result['success']) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        AuditLogService::log('backup.created', [
            'category' => 'system',
            'target_type' => 'backup',
            'target_id' => $result['backup_id'],
            'target_name' => $result['reference'],
            'description' => "Backup created · {$result['size_human']} · {$result['records_count']} records · {$result['tables_count']} tables",
            'severity' => 'info',
        ]);
        
        return back()->with('success', sprintf(
            'Backup created · %s · %s · %d tables · %d records · %ds',
            $result['reference'],
            $result['size_human'],
            $result['tables_count'],
            $result['records_count'],
            $result['duration_seconds']
        ));
    }
    
    public function download($id)
    {
        $backup = DB::table('aurum_backups')->find($id);
        if (!$backup) abort(404, 'Backup not found');
        if (!File::exists($backup->filepath)) abort(404, 'File missing on disk');
        
        AuditLogService::log('backup.downloaded', [
            'category' => 'system',
            'target_type' => 'backup',
            'target_id' => $id,
            'target_name' => $backup->reference,
            'description' => 'Backup downloaded',
            'severity' => 'info',
        ]);
        
        return response()->download($backup->filepath, $backup->filename);
    }
    
    public function delete($id, BackupService $service)
    {
        $backup = DB::table('aurum_backups')->find($id);
        if (!$backup) return back()->withErrors(['error' => 'Not found']);
        
        $result = $service->deleteBackup((int)$id);
        if (isset($result['error'])) return back()->withErrors(['error' => $result['error']]);
        
        AuditLogService::log('backup.deleted', [
            'category' => 'system',
            'target_type' => 'backup',
            'target_id' => $id,
            'target_name' => $backup->reference,
            'description' => 'Backup deleted',
            'severity' => 'warning',
        ]);
        
        return back()->with('success', 'Backup deleted');
    }
    
    public function cleanup(BackupService $service)
    {
        $deleted = $service->cleanupOldBackups(30);
        return back()->with('success', "Cleaned up $deleted old backups (kept 30 most recent)");
    }
}
