<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccessRequest extends Model
{
    use HasFactory;
    
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_INVITED = 'invited';
    
    protected $fillable = [
        'name', 'email', 'message',
        'ip_address', 'user_agent',
        'utm_source', 'utm_medium', 'utm_campaign',
        'status', 'admin_notes',
        'reviewed_at', 'reviewed_by',
    ];
    
    protected $casts = [
        'reviewed_at' => 'datetime',
    ];
    
    protected static function booted(): void
    {
        static::creating(function ($model) {
            $model->status ??= self::STATUS_PENDING;
        });
    }
}
