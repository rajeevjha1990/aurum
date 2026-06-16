<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KYCController extends Controller
{
    /**
     * List all KYC submissions
     */
    public function index()
    {
        $submissions = DB::table('aurum_kyc_submissions')
            ->leftJoin('aurum_users', 'aurum_kyc_submissions.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_kyc_submissions.*',
                'aurum_users.name as user_name',
                'aurum_users.email as user_email',
                'aurum_users.phone as user_phone',
                'aurum_users.role as user_role'
            )
            ->orderBy('aurum_kyc_submissions.id', 'desc')
            ->limit(100)
            ->get();
        
        $stats = [
            'total' => DB::table('aurum_kyc_submissions')->count(),
            'pending' => DB::table('aurum_kyc_submissions')->where('status', 'pending')->count(),
            'approved' => DB::table('aurum_kyc_submissions')->where('status', 'approved')->count(),
            'rejected' => DB::table('aurum_kyc_submissions')->where('status', 'rejected')->count(),
            'verified_users' => DB::table('aurum_users')->where('is_kyc_verified', 1)->count(),
            'unverified_users' => DB::table('aurum_users')->where('is_kyc_verified', 0)->count(),
        ];
        
        return view('app.admin.kyc.index', compact('submissions', 'stats'));
    }
    
    /**
     * View specific KYC submission with documents
     */
    public function show($id)
    {
        $submission = DB::table('aurum_kyc_submissions')
            ->leftJoin('aurum_users', 'aurum_kyc_submissions.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_kyc_submissions.*',
                'aurum_users.name as user_name',
                'aurum_users.email as user_email',
                'aurum_users.phone as user_phone',
                'aurum_users.role as user_role',
                'aurum_users.is_kyc_verified',
                'aurum_users.kyc_verified_at'
            )
            ->where('aurum_kyc_submissions.id', $id)
            ->first();
        
        if (!$submission) {
            return redirect()->route('app.admin.kyc')->withErrors(['error' => 'Submission not found']);
        }
        
        $documents = DB::table('aurum_kyc_documents')
            ->where('kyc_submission_id', $id)
            ->orderBy('document_type')
            ->get();
        
        return view('app.admin.kyc.show', compact('submission', 'documents'));
    }
    
    /**
     * Approve KYC submission
     */
    public function approve(Request $request, $id)
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);
        
        $submission = DB::table('aurum_kyc_submissions')->find($id);
        if (!$submission) {
            return back()->withErrors(['error' => 'Submission not found']);
        }
        
        if ($submission->status === 'approved') {
            return back()->withErrors(['error' => 'Already approved']);
        }
        
        DB::beginTransaction();
        try {
            // Update submission
            DB::table('aurum_kyc_submissions')
                ->where('id', $id)
                ->update([
                    'status' => 'approved',
                    'admin_notes' => $validated['notes'] ?? null,
                    'reviewed_by' => \Auth::guard('aurum')->id() ?? 1,
                    'reviewed_at' => now(),
                    'rejection_reason' => null,
                    'updated_at' => now(),
                ]);
            
            // Update user as verified
            DB::table('aurum_users')
                ->where('id', $submission->aurum_user_id)
                ->update([
                    'is_kyc_verified' => 1,
                    'kyc_verified_at' => now(),
                    'updated_at' => now(),
                ]);
            
            // Mark all documents as approved
            DB::table('aurum_kyc_documents')
                ->where('kyc_submission_id', $id)
                ->update([
                    'verification_status' => 'verified',
                    'rejection_reason' => null,
                    'updated_at' => now(),
                ]);
            
            DB::commit();
            
            return back()->with('success', 'KYC approved · User verified');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Reject KYC submission
     */
    public function reject(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);
        
        $submission = DB::table('aurum_kyc_submissions')->find($id);
        if (!$submission) {
            return back()->withErrors(['error' => 'Submission not found']);
        }
        
        DB::beginTransaction();
        try {
            DB::table('aurum_kyc_submissions')
                ->where('id', $id)
                ->update([
                    'status' => 'rejected',
                    'rejection_reason' => $validated['reason'],
                    'reviewed_by' => \Auth::guard('aurum')->id() ?? 1,
                    'reviewed_at' => now(),
                    'updated_at' => now(),
                ]);
            
            // Set user as unverified
            DB::table('aurum_users')
                ->where('id', $submission->aurum_user_id)
                ->update([
                    'is_kyc_verified' => 0,
                    'updated_at' => now(),
                ]);
            
            DB::commit();
            
            return back()->with('success', 'KYC rejected · Reason recorded');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Create test KYC submission (for demo/testing)
     */
    public function createTest(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:aurum_users,id',
        ]);
        
        $exists = DB::table('aurum_kyc_submissions')
            ->where('aurum_user_id', $validated['user_id'])
            ->where('status', 'pending')
            ->exists();
        
        if ($exists) {
            return back()->withErrors(['error' => 'User already has pending KYC']);
        }
        
        $user = DB::table('aurum_users')->find($validated['user_id']);
        
        DB::table('aurum_kyc_submissions')->insert([
            'reference' => 'KYC' . strtoupper(Str::random(10)),
            'aurum_user_id' => $validated['user_id'],
            'full_name' => $user->name,
            'date_of_birth' => '1990-01-01',
            'pan_number' => 'TEST' . strtoupper(Str::random(6)),
            'aadhaar_number' => str_pad(rand(0, 999999999999), 12, '0', STR_PAD_LEFT),
            'address_line1' => 'Test Address Line 1',
            'address_line2' => 'Apartment 4B',
            'city' => 'Patna',
            'state' => 'Bihar',
            'pincode' => '800001',
            'country' => 'IN',
            'status' => 'pending',
            'submitted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        return back()->with('success', "Test KYC submitted for {$user->name}");
    }
}
