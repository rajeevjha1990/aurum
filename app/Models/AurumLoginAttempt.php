<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AurumLoginAttempt extends Model
{
    protected $table = 'aurum_login_attempts';

    public $timestamps = false;

    protected $fillable = [
        'email',
        'ip_address',
        'user_agent',
        'successful',
        'failure_reason',
        'attempted_at',
    ];

    protected $casts = [
        'successful' => 'boolean',
        'attempted_at' => 'datetime',
    ];
}
