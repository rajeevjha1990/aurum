<?php

namespace App\Models;

use App\Domain\Users\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
class AurumUser extends Authenticatable
{

    use HasApiTokens,HasFactory, Notifiable, SoftDeletes;

    protected $table = 'aurum_users';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'status',
        'avatar',
        'country',
        'timezone',
        'language',
        'referral_code',
        'referred_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        '2fa_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            '2fa_enabled_at' => 'datetime',
            'kyc_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
            'is_2fa_enabled' => 'boolean',
            'is_kyc_verified' => 'boolean',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * Generate unique referral code on creation
     */
    protected static function booted(): void
    {
        static::creating(function ($user) {
            if (empty($user->referral_code)) {
                $user->referral_code = 'AUR' . strtoupper(Str::random(8));
            }
        });
    }

    /**
     * Check if user has role
     */
    public function hasRole(UserRole|string $role): bool
    {
        $roleValue = $role instanceof UserRole ? $role->value : $role;
        return $this->role->value === $roleValue;
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::ADMIN);
    }

    /**
     * Check if user has permission
     */
    public function hasPermission(string $permission): bool
    {
        $permissions = $this->role->permissions();
        return in_array('*', $permissions) || in_array($permission, $permissions);
    }

    /**
     * Check if account is locked
     */
    public function isLocked(): bool
    {
        return $this->locked_until && $this->locked_until->isFuture();
    }

    /**
     * Check if account is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Record successful login
     */
    public function recordLogin(string $ipAddress): void
    {
        $this->update([
            'last_login_at' => now(),
            'last_login_ip' => $ipAddress,
            'login_count' => $this->login_count + 1,
            'failed_login_count' => 0,
            'locked_until' => null,
        ]);
    }

    /**
     * Record failed login attempt
     */
    public function recordFailedLogin(): void
    {
        $newCount = $this->failed_login_count + 1;
        $maxAttempts = config('safety.account.max_failed_logins', 5);
        $lockoutMinutes = config('safety.account.lockout_minutes', 30);
        
        $update = ['failed_login_count' => $newCount];
        
        if ($newCount >= $maxAttempts) {
            $update['locked_until'] = now()->addMinutes($lockoutMinutes);
        }
        
        $this->update($update);
    }

    /**
     * Devices relationship
     */
    public function devices()
    {
        return $this->hasMany(\App\Models\AurumUserDevice::class, 'aurum_user_id');
    }

    /**
     * Backup codes relationship
     */
    public function backupCodes()
    {
        return $this->hasMany(\App\Models\AurumBackupCode::class, 'aurum_user_id');
    }

    /**
     * Get dashboard route based on role
     */
    public function getDashboardRoute(): string
    {
        return $this->role->dashboardRoute();
    }
}
