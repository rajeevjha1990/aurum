<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserProfileController extends Controller
{
    private function userId(): int
    {
        return \Auth::guard('aurum')->id() ?? 0;
    }
    
    /**
     * Profile dashboard
     */
    public function index()
    {
        $userId = $this->userId();
        $user = DB::table('aurum_users')->find($userId);
        
        $bankAccounts = DB::table('aurum_user_bank_accounts')
            ->where('aurum_user_id', $userId)
            ->whereNull('deleted_at')
            ->orderBy('is_primary', 'desc')
            ->get();
        
        $preferences = DB::table('aurum_notification_preferences')
            ->where('aurum_user_id', $userId)
            ->first();
        
        if (!$preferences) {
            DB::table('aurum_notification_preferences')->insert([
                'aurum_user_id' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $preferences = DB::table('aurum_notification_preferences')
                ->where('aurum_user_id', $userId)->first();
        }
        
        $kycStatus = DB::table('aurum_kyc_submissions')
            ->where('aurum_user_id', $userId)
            ->orderBy('id', 'desc')
            ->first();
        
        $recentChanges = DB::table('aurum_profile_changes')
            ->where('aurum_user_id', $userId)
            ->orderBy('changed_at', 'desc')
            ->limit(10)
            ->get();
        
        $recentLogins = DB::table('aurum_user_devices')
            ->where('aurum_user_id', $userId)
            ->orderBy('last_active_at', 'desc')
            ->limit(5)
            ->get();
        
        return view('app.user.profile.index', compact(
            'user', 'bankAccounts', 'preferences', 'kycStatus', 'recentChanges', 'recentLogins'
        ));
    }
    
    /**
     * Update basic info (name, phone)
     */
    public function updateInfo(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'phone' => 'nullable|string|max:20',
            'language' => 'nullable|string|max:10',
            'timezone' => 'nullable|string|max:50',
        ]);
        
        $userId = $this->userId();
        $oldUser = DB::table('aurum_users')->find($userId);
        
        DB::table('aurum_users')
            ->where('id', $userId)
            ->update(array_merge($validated, ['updated_at' => now()]));
        
        // Audit profile changes
        foreach ($validated as $field => $newValue) {
            if (($oldUser->$field ?? null) !== $newValue) {
                DB::table('aurum_profile_changes')->insert([
                    'aurum_user_id' => $userId,
                    'field_name' => $field,
                    'old_value' => $oldUser->$field ?? null,
                    'new_value' => $newValue,
                    'ip_address' => $request->ip(),
                    'changed_at' => now(),
                ]);
            }
        }
        
        AuditLogService::log('profile.update', [
            'category' => 'user',
            'target_type' => 'aurum_users',
            'target_id' => $userId,
            'description' => 'User updated profile info',
            'old_values' => $validated, // Limited values for privacy
            'severity' => 'info',
        ]);
        
        return back()->with('success', 'Profile updated');
    }
    
    /**
     * Add bank account
     */
    public function addBankAccount(Request $request)
    {
        $validated = $request->validate([
            'account_holder_name' => 'required|string|max:200',
            'bank_name' => 'required|string|max:200',
            'account_number' => 'required|string|max:50',
            'ifsc_code' => 'required|string|max:20',
            'branch_name' => 'nullable|string|max:200',
            'account_type' => 'required|in:savings,current',
            'is_primary' => 'nullable|boolean',
        ]);
        
        $userId = $this->userId();
        
        // If marking as primary, unset others
        if (!empty($validated['is_primary'])) {
            DB::table('aurum_user_bank_accounts')
                ->where('aurum_user_id', $userId)
                ->update(['is_primary' => false]);
        }
        
        // First bank = auto primary
        $count = DB::table('aurum_user_bank_accounts')
            ->where('aurum_user_id', $userId)
            ->whereNull('deleted_at')
            ->count();
        
        $id = DB::table('aurum_user_bank_accounts')->insertGetId([
            'aurum_user_id' => $userId,
            'account_holder_name' => $validated['account_holder_name'],
            'bank_name' => $validated['bank_name'],
            'account_number' => $validated['account_number'],
            'ifsc_code' => strtoupper($validated['ifsc_code']),
            'branch_name' => $validated['branch_name'] ?? null,
            'account_type' => $validated['account_type'],
            'is_primary' => $count === 0 ? true : ($validated['is_primary'] ?? false),
            'is_verified' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        AuditLogService::log('profile.bank_added', [
            'category' => 'user',
            'target_type' => 'bank_account',
            'target_id' => $id,
            'description' => 'Added bank account · ' . $validated['bank_name'] . ' · ' . substr($validated['account_number'], -4),
            'severity' => 'warning',
        ]);
        
        return back()->with('success', 'Bank account added · Awaiting admin verification');
    }
    
    /**
     * Delete bank account
     */
    public function deleteBankAccount($id)
    {
        $userId = $this->userId();
        
        $account = DB::table('aurum_user_bank_accounts')
            ->where('id', $id)
            ->where('aurum_user_id', $userId)
            ->first();
        
        if (!$account) return back()->withErrors(['error' => 'Account not found']);
        
        DB::table('aurum_user_bank_accounts')
            ->where('id', $id)
            ->update(['deleted_at' => now()]);
        
        AuditLogService::log('profile.bank_deleted', [
            'category' => 'user',
            'target_type' => 'bank_account',
            'target_id' => $id,
            'description' => 'Deleted bank account',
            'severity' => 'warning',
        ]);
        
        return back()->with('success', 'Bank account deleted');
    }
    
    /**
     * Set primary bank
     */
    public function setPrimaryBank($id)
    {
        $userId = $this->userId();
        
        $account = DB::table('aurum_user_bank_accounts')
            ->where('id', $id)
            ->where('aurum_user_id', $userId)
            ->first();
        
        if (!$account) return back()->withErrors(['error' => 'Account not found']);
        
        DB::table('aurum_user_bank_accounts')
            ->where('aurum_user_id', $userId)
            ->update(['is_primary' => false]);
        
        DB::table('aurum_user_bank_accounts')
            ->where('id', $id)
            ->update(['is_primary' => true, 'updated_at' => now()]);
        
        return back()->with('success', 'Primary bank updated');
    }
    
    /**
     * Update notification preferences
     */
    public function updateNotifications(Request $request)
    {
        $userId = $this->userId();
        
        $fields = [
            'email_trade_executed', 'email_trade_closed', 'email_kyc_status',
            'email_withdrawal_status', 'email_deposit_received', 'email_p2p_activity',
            'email_login_alerts', 'email_margin_call', 'email_marketing',
            'sms_trade_executed', 'sms_margin_call', 'sms_login_alerts', 'sms_otp',
            'telegram_enabled', 'telegram_all_trades', 'telegram_signals', 'telegram_margin_call',
        ];
        
        $updates = ['updated_at' => now()];
        foreach ($fields as $f) {
            $updates[$f] = $request->has($f) ? true : false;
        }
        
        // Telegram chat ID
        if ($request->filled('telegram_chat_id')) {
            $updates['telegram_chat_id'] = $request->input('telegram_chat_id');
        }
        
        DB::table('aurum_notification_preferences')
            ->where('aurum_user_id', $userId)
            ->update($updates);
        
        return back()->with('success', 'Notification preferences updated');
    }
    
    /**
     * Change password
     */
    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:8|confirmed',
        ]);
        
        $userId = $this->userId();
        $user = DB::table('aurum_users')->find($userId);
        
        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Current password incorrect']);
        }
        
        DB::table('aurum_users')
            ->where('id', $userId)
            ->update([
                'password' => Hash::make($validated['new_password']),
                'updated_at' => now(),
            ]);
        
        AuditLogService::log('profile.password_changed', [
            'category' => 'auth',
            'target_type' => 'aurum_users',
            'target_id' => $userId,
            'description' => 'Password changed',
            'severity' => 'warning',
        ]);
        
        return back()->with('success', 'Password changed successfully');
    }
    
    /**
     * Revoke device (logout from device)
     */
    public function revokeDevice($id)
    {
        $userId = $this->userId();
        
        $device = DB::table('aurum_user_devices')
            ->where('id', $id)
            ->where('aurum_user_id', $userId)
            ->first();
        
        if (!$device) return back()->withErrors(['error' => 'Device not found']);
        
        DB::table('aurum_user_devices')->where('id', $id)->delete();
        
        // Delete sessions for this device too
        DB::table('sessions')->where('user_id', $userId)->delete();
        
        AuditLogService::log('profile.device_revoked', [
            'category' => 'auth',
            'target_type' => 'device',
            'target_id' => $id,
            'description' => 'Device revoked: ' . ($device->device_name ?? 'unknown'),
            'severity' => 'warning',
        ]);
        
        return back()->with('success', 'Device access revoked');
    }
}
