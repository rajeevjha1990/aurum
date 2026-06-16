<?php

namespace App\Services\Auth;

use App\Models\AurumUser;
use App\Models\AurumBackupCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    private Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    /**
     * Generate new 2FA secret for user
     */
    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    /**
     * Get QR code URL for authenticator app
     */
    public function getQrCodeUrl(AurumUser $user, string $secret): string
    {
        $companyName = config('aurum.name', 'Aurum Trade');
        
        return $this->google2fa->getQRCodeUrl(
            $companyName,
            $user->email,
            $secret
        );
    }

    /**
     * Get QR code as image URL (using external service)
     */
    public function getQrCodeImage(string $qrCodeUrl): string
    {
        // Use Google Charts API for QR code rendering (no extra package needed)
        return 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($qrCodeUrl);
    }

    /**
     * Verify TOTP code
     */
    public function verifyCode(string $secret, string $code): bool
    {
        return $this->google2fa->verifyKey($secret, $code, 2);
    }

    /**
     * Generate 8 backup codes
     */
    public function generateBackupCodes(AurumUser $user): array
    {
        // Delete existing codes
        AurumBackupCode::where('aurum_user_id', $user->id)->delete();
        
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $code = strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4));
            $codes[] = $code;
            
            AurumBackupCode::create([
                'aurum_user_id' => $user->id,
                'code_hash' => Hash::make($code),
                'is_used' => false,
            ]);
        }
        
        return $codes;
    }

    /**
     * Verify backup code (one-time use)
     */
    public function verifyBackupCode(AurumUser $user, string $code): bool
    {
        $backupCodes = AurumBackupCode::where('aurum_user_id', $user->id)
            ->where('is_used', false)
            ->get();
        
        foreach ($backupCodes as $backupCode) {
            if (Hash::check($code, $backupCode->code_hash)) {
                $backupCode->update([
                    'is_used' => true,
                    'used_at' => now(),
                ]);
                return true;
            }
        }
        
        return false;
    }

    /**
     * Enable 2FA for user
     */
    public function enable(AurumUser $user, string $secret): void
    {
        $user->update([
            'is_2fa_enabled' => true,
            '2fa_secret' => encrypt($secret),
            '2fa_enabled_at' => now(),
        ]);
    }

    /**
     * Disable 2FA for user
     */
    public function disable(AurumUser $user): void
    {
        $user->update([
            'is_2fa_enabled' => false,
            '2fa_secret' => null,
            '2fa_enabled_at' => null,
        ]);
        
        // Delete backup codes
        AurumBackupCode::where('aurum_user_id', $user->id)->delete();
    }

    /**
     * Get decrypted secret for user
     */
    public function getSecret(AurumUser $user): ?string
    {
        if (!$user->is_2fa_enabled || !$user->{'2fa_secret'}) {
            return null;
        }
        
        try {
            return decrypt($user->{'2fa_secret'});
        } catch (\Exception $e) {
            return null;
        }
    }
}
