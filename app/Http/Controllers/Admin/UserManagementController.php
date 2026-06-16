<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\Trading\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    /**
     * List all users
     */
    public function index(Request $request)
    {
        $role = (string) $request->get('role', 'all');
        // Accept only known roles to avoid accidental filters
        $allowedRoles = ['all', 'user', 'agent', 'employee', 'admin'];
        if (!in_array($role, $allowedRoles, true)) {
            $role = 'all';
        }
        $search = $request->get('search', '');
        
        $query = DB::table('aurum_users')
            ->leftJoin('aurum_wallets', 'aurum_users.id', '=', 'aurum_wallets.aurum_user_id')
            ->select(
                'aurum_users.*',
                'aurum_wallets.balance_usc'
            )
            ->whereNull('aurum_users.deleted_at')
            ->orderBy('aurum_users.created_at', 'desc');
        
        if ($role !== 'all') {
            // force exact match on role column
            $query->where('aurum_users.role', '=', $role);
        }
        
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('aurum_users.name', 'like', "%{$search}%")
                  ->orWhere('aurum_users.email', 'like', "%{$search}%")
                  ->orWhere('aurum_users.phone', 'like', "%{$search}%")
                  ->orWhere('aurum_users.referral_code', 'like', "%{$search}%");
            });
        }
        
        $users = $query->limit(100)->get();
        
        $stats = [
            'total' => DB::table('aurum_users')->whereNull('deleted_at')->count(),
            'users' => DB::table('aurum_users')->where('role', 'user')->whereNull('deleted_at')->count(),
            'agents' => DB::table('aurum_users')->where('role', 'agent')->whereNull('deleted_at')->count(),
            'employees' => DB::table('aurum_users')->where('role', 'employee')->whereNull('deleted_at')->count(),
            'admins' => DB::table('aurum_users')->where('role', 'admin')->whereNull('deleted_at')->count(),
            'kyc_verified' => DB::table('aurum_users')->where('is_kyc_verified', 1)->whereNull('deleted_at')->count(),
        ];
        
        return view('app.admin.users.index', compact('users', 'stats', 'role', 'search'));
    }
    
    /**
     * Show create form
     */
    public function create()
    {
        return view('app.admin.users.create');
    }
    
    /**
     * Store new user (agent/employee/admin)
     */
    public function store(Request $request, WalletService $walletService)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'email' => 'required|email|unique:aurum_users,email',
            'phone' => 'nullable|string|max:20|unique:aurum_users,phone',
            'password' => 'required|string|min:8|confirmed',
            'role' => ['required', Rule::in(['agent', 'employee', 'admin'])],
            'send_welcome_email' => 'nullable|boolean',
            'auto_kyc_verify' => 'nullable|boolean',
        ]);
        
        DB::beginTransaction();
        try {
            $referralCode = 'AUR' . strtoupper(Str::random(8));
            
            $userId = DB::table('aurum_users')->insertGetId([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'status' => 'active',
                'is_kyc_verified' => !empty($validated['auto_kyc_verify']) ? 1 : 0,
                'kyc_verified_at' => !empty($validated['auto_kyc_verify']) ? now() : null,
                'country' => 'IN',
                'timezone' => 'Asia/Kolkata',
                'language' => 'en',
                'referral_code' => $referralCode,
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Create wallet
            DB::table('aurum_wallets')->insert([
                'aurum_user_id' => $userId,
                'balance_usc' => 0,
                'locked_usc' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            AuditLogService::log('user.created_by_admin', [
                'category' => 'user',
                'target_type' => 'aurum_users',
                'target_id' => $userId,
                'target_name' => $validated['name'],
                'description' => 'Admin created ' . $validated['role'] . ' account · ' . $validated['email'],
                'new_values' => [
                    'role' => $validated['role'],
                    'auto_kyc' => !empty($validated['auto_kyc_verify']),
                ],
                'severity' => 'warning',
            ]);
            
            DB::commit();
            
            return redirect()->route('app.admin.users.show', $userId)
                ->with('success', $validated['role'] . ' created · Login email: ' . $validated['email'] . ' · Referral: ' . $referralCode);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }
    
    /**
     * Show user detail
     */
    public function show($id)
    {
        $user = DB::table('aurum_users')
            ->leftJoin('aurum_wallets', 'aurum_users.id', '=', 'aurum_wallets.aurum_user_id')
            ->select(
                'aurum_users.*',
                'aurum_wallets.balance_usc',
                'aurum_wallets.locked_usc'
            )
            ->where('aurum_users.id', $id)
            ->first();
        
        if (!$user) return redirect()->route('app.admin.users')->withErrors(['error' => 'User not found']);
        
        // Referred by
        $referredBy = null;
        if ($user->referred_by) {
            $referredBy = DB::table('aurum_users')->find($user->referred_by);
        }
        
        // Their referrals
        $referrals = DB::table('aurum_users')
            ->where('referred_by', $id)
            ->select('id', 'name', 'email', 'role', 'is_kyc_verified', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Recent trades
        $trades = DB::table('aurum_virtual_trades')
            ->where('aurum_user_id', $id)
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();
        
        // Audit log
        $auditLogs = DB::table('aurum_audit_logs')
            ->where(function ($q) use ($id) {
                $q->where('actor_user_id', $id)
                  ->orWhere(function ($qq) use ($id) {
                      $qq->where('target_type', 'aurum_users')
                         ->where('target_id', $id);
                  });
            })
            ->orderBy('id', 'desc')
            ->limit(20)
            ->get();
        
        return view('app.admin.users.show', compact('user', 'referredBy', 'referrals', 'trades', 'auditLogs'));
    }
    
    /**
     * Update user (admin can change role, status, etc)
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'phone' => 'nullable|string|max:20',
            'role' => ['required', Rule::in(['user', 'agent', 'employee', 'admin'])],
            'status' => ['required', Rule::in(['active', 'suspended', 'pending'])],
            'is_kyc_verified' => 'nullable|boolean',
        ]);
        
        $oldUser = DB::table('aurum_users')->find($id);
        if (!$oldUser) return back()->withErrors(['error' => 'User not found']);
        
        $updates = array_merge($validated, [
            'is_kyc_verified' => !empty($validated['is_kyc_verified']),
            'updated_at' => now(),
        ]);
        
        if (!empty($validated['is_kyc_verified']) && !$oldUser->is_kyc_verified) {
            $updates['kyc_verified_at'] = now();
        }
        
        DB::table('aurum_users')->where('id', $id)->update($updates);
        
        AuditLogService::log('user.updated_by_admin', [
            'category' => 'user',
            'target_type' => 'aurum_users',
            'target_id' => $id,
            'target_name' => $validated['name'],
            'old_values' => ['role' => $oldUser->role, 'status' => $oldUser->status],
            'new_values' => ['role' => $validated['role'], 'status' => $validated['status']],
            'severity' => 'warning',
        ]);
        
        return back()->with('success', 'User updated');
    }
    
    /**
     * Reset user password
     */
    public function resetPassword(Request $request, $id)
    {
        $validated = $request->validate([
            'new_password' => 'required|min:8',
        ]);
        
        $user = DB::table('aurum_users')->find($id);
        if (!$user) return back()->withErrors(['error' => 'User not found']);
        
        DB::table('aurum_users')->where('id', $id)->update([
            'password' => Hash::make($validated['new_password']),
            'updated_at' => now(),
        ]);
        
        AuditLogService::log('user.password_reset_by_admin', [
            'category' => 'auth',
            'target_type' => 'aurum_users',
            'target_id' => $id,
            'target_name' => $user->name,
            'description' => 'Admin reset password for ' . $user->email,
            'severity' => 'critical',
        ]);
        
        return back()->with('success', 'Password reset · share new password securely with user');
    }
}
