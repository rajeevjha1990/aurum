<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Exception;

class BackupService
{
    private string $backupPath;
    
    public function __construct()
    {
        $this->backupPath = storage_path('app/backups');
        if (!File::exists($this->backupPath)) {
            File::makeDirectory($this->backupPath, 0755, true);
        }
    }
    
    /**
     * Create database backup
     */
    public function createDatabaseBackup(?int $triggeredBy = null, string $type = 'manual'): array
    {
        $startTime = time();
        $reference = 'BKP' . date('YmdHis') . strtoupper(Str::random(4));
        $filename = $reference . '.sql';
        $filepath = $this->backupPath . '/' . $filename;
        
        // Create DB record
        $backupId = DB::table('aurum_backups')->insertGetId([
            'reference' => $reference,
            'type' => $type,
            'backup_type' => 'database',
            'filename' => $filename,
            'filepath' => $filepath,
            'status' => 'in_progress',
            'triggered_by' => $triggeredBy,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        try {
            // Get all aurum tables
            $tables = DB::select("SHOW TABLES LIKE 'aurum_%'");
            $tableNames = [];
            $totalRecords = 0;
            $sql = "-- Aurum Database Backup\n";
            $sql .= "-- Reference: $reference\n";
            $sql .= "-- Date: " . now()->toDateTimeString() . "\n";
            $sql .= "-- Database: " . config('database.connections.mysql.database') . "\n\n";
            $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";
            
            foreach ($tables as $table) {
                $tableName = array_values((array)$table)[0];
                $tableNames[] = $tableName;
                
                // Drop and create
                $createStatement = DB::select("SHOW CREATE TABLE `$tableName`")[0];
                $createSql = array_values((array)$createStatement)[1];
                $sql .= "-- Table: $tableName\n";
                $sql .= "DROP TABLE IF EXISTS `$tableName`;\n";
                $sql .= $createSql . ";\n\n";
                
                // Data
                $rows = DB::table($tableName)->get();
                $totalRecords += $rows->count();
                
                if ($rows->count() > 0) {
                    $columns = array_keys((array)$rows->first());
                    $columnList = '`' . implode('`,`', $columns) . '`';
                    
                    $sql .= "INSERT INTO `$tableName` ($columnList) VALUES\n";
                    
                    $valuesParts = [];
                    foreach ($rows as $row) {
                        $rowArray = (array)$row;
                        $escapedValues = [];
                        foreach ($rowArray as $value) {
                            if (is_null($value)) {
                                $escapedValues[] = 'NULL';
                            } elseif (is_numeric($value) && !is_string($value)) {
                                $escapedValues[] = $value;
                            } else {
                                $escapedValues[] = "'" . addslashes($value) . "'";
                            }
                        }
                        $valuesParts[] = '(' . implode(',', $escapedValues) . ')';
                    }
                    
                    $sql .= implode(",\n", $valuesParts) . ";\n\n";
                }
            }
            
            $sql .= "\nSET FOREIGN_KEY_CHECKS=1;\n";
            
            // Write to file
            File::put($filepath, $sql);
            
            // Compress to .sql.gz
            $gzFile = $filepath . '.gz';
            $fp = gzopen($gzFile, 'wb9');
            gzwrite($fp, $sql);
            gzclose($fp);
            
            // Replace .sql with .sql.gz
            File::delete($filepath);
            $filepath = $gzFile;
            $filename = $filename . '.gz';
            
            $size = File::size($filepath);
            $duration = time() - $startTime;
            
            // Update backup record
            DB::table('aurum_backups')->where('id', $backupId)->update([
                'filename' => $filename,
                'filepath' => $filepath,
                'size_bytes' => $size,
                'tables_included' => json_encode($tableNames),
                'records_count' => $totalRecords,
                'duration_seconds' => $duration,
                'status' => 'completed',
                'completed_at' => now(),
                'updated_at' => now(),
            ]);
            
            return [
                'success' => true,
                'backup_id' => $backupId,
                'reference' => $reference,
                'filename' => $filename,
                'size_bytes' => $size,
                'size_human' => $this->humanSize($size),
                'tables_count' => count($tableNames),
                'records_count' => $totalRecords,
                'duration_seconds' => $duration,
            ];
        } catch (Exception $e) {
            DB::table('aurum_backups')->where('id', $backupId)->update([
                'status' => 'failed',
                'error_message' => substr($e->getMessage(), 0, 500),
                'updated_at' => now(),
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    /**
     * List all backups
     */
    public function listBackups(int $limit = 50): array
    {
        return DB::table('aurum_backups')
            ->leftJoin('aurum_users', 'aurum_backups.triggered_by', '=', 'aurum_users.id')
            ->select('aurum_backups.*', 'aurum_users.name as triggered_by_name')
            ->orderBy('aurum_backups.id', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }
    
    /**
     * Delete backup
     */
    public function deleteBackup(int $backupId): array
    {
        $backup = DB::table('aurum_backups')->find($backupId);
        if (!$backup) return ['error' => 'Backup not found'];
        
        if (File::exists($backup->filepath)) {
            File::delete($backup->filepath);
        }
        
        DB::table('aurum_backups')->where('id', $backupId)->delete();
        
        return ['success' => true];
    }
    
    /**
     * Get backup stats
     */
    public function getStats(): array
    {
        $totalSize = DB::table('aurum_backups')->where('status', 'completed')->sum('size_bytes');
        
        return [
            'total_backups' => DB::table('aurum_backups')->count(),
            'completed' => DB::table('aurum_backups')->where('status', 'completed')->count(),
            'failed' => DB::table('aurum_backups')->where('status', 'failed')->count(),
            'total_size_bytes' => $totalSize,
            'total_size_human' => $this->humanSize($totalSize),
            'last_backup' => DB::table('aurum_backups')
                ->where('status', 'completed')
                ->orderBy('id', 'desc')
                ->first(),
        ];
    }
    
    /**
     * Clean up old backups (keep last N)
     */
    public function cleanupOldBackups(int $keepCount = 30): int
    {
        $oldBackups = DB::table('aurum_backups')
            ->where('status', 'completed')
            ->orderBy('id', 'desc')
            ->skip($keepCount)
            ->take(100)
            ->get();
        
        $deleted = 0;
        foreach ($oldBackups as $backup) {
            if (File::exists($backup->filepath)) {
                File::delete($backup->filepath);
            }
            DB::table('aurum_backups')->where('id', $backup->id)->delete();
            $deleted++;
        }
        
        return $deleted;
    }
    
    /**
     * Human-readable file size
     */
    private function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }
}
