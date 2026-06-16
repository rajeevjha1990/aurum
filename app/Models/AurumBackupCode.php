<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AurumBackupCode extends Model
{
    protected $table = 'aurum_2fa_backup_codes';

    protected $fillable = [
        'aurum_user_id',
        'code_hash',
        'is_used',
        'used_at',
    ];

    protected $casts = [
        'is_used' => 'boolean',
        'used_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(AurumUser::class, 'aurum_user_id');
    }
}
