<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    /**
     * Get setting value (with caching)
     */
    public static function get(string $key, $default = null)
    {
        $value = Cache::remember("setting_{$key}", 300, function () use ($key) {
            $setting = DB::table('aurum_settings')->where('key', $key)->first();
            if (!$setting) return null;
            
            return match($setting->type) {
                'integer' => (int)$setting->value,
                'decimal' => (float)$setting->value,
                'boolean' => $setting->value === '1' || $setting->value === 'true',
                'json' => json_decode($setting->value, true),
                default => $setting->value,
            };
        });
        
        return $value ?? $default;
    }
    
    /**
     * Set setting value
     */
    public static function set(string $key, $value, string $type = 'string', string $group = 'general', ?string $description = null): bool
    {
        if ($type === 'json') $value = json_encode($value);
        if ($type === 'boolean') $value = $value ? '1' : '0';
        
        $result = DB::table('aurum_settings')->updateOrInsert(
            ['key' => $key],
            [
                'value' => (string)$value,
                'type' => $type,
                'group' => $group,
                'description' => $description,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
        
        Cache::forget("setting_{$key}");
        return true;
    }
    
    /**
     * Get all settings by group
     */
    public static function getGroup(string $group): array
    {
        return DB::table('aurum_settings')
            ->where('group', $group)
            ->get()
            ->toArray();
    }
    
    /**
     * Get all settings
     */
    public static function getAll(): array
    {
        return DB::table('aurum_settings')
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->toArray();
    }
}
