<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AurumUserDevice extends Model
{
    protected $table = 'aurum_user_devices';

    protected $fillable = [
        'aurum_user_id',
        'device_id',
        'device_name',
        'device_type',
        'browser',
        'platform',
        'ip_address',
        'location',
        'last_active_at',
        'is_trusted',
    ];

    protected $casts = [
        'last_active_at' => 'datetime',
        'is_trusted' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(AurumUser::class, 'aurum_user_id');
    }
}
