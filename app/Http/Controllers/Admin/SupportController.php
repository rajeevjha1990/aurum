<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SupportTicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupportController extends Controller
{
    public function index(Request $request, SupportTicketService $service)
    {
        $filters = [
            'status' => $request->get('status'),
            'priority' => $request->get('priority'),
            'category' => $request->get('category'),
        ];
        
        $tickets = $service->getTickets($filters);
        $stats = $service->getStats();
        
        return view('app.admin.support.index', compact('tickets', 'stats', 'filters'));
    }
    
    public function show($id, SupportTicketService $service)
    {
        $ticket = $service->getTicketWithMessages((int)$id);
        if (!$ticket) {
            return redirect()->route('app.admin.support')->withErrors(['error' => 'Ticket not found']);
        }
        
        // Mark user messages as read
        DB::table('aurum_support_messages')
            ->where('ticket_id', $id)
            ->where('sender_role', 'user')
            ->update(['is_read_by_admin' => true]);
        
        return view('app.admin.support.show', compact('ticket'));
    }
    
    public function reply(Request $request, $id, SupportTicketService $service)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:5000',
            'internal_note' => 'nullable|boolean',
        ]);
        
        $isInternal = !empty($validated['internal_note']);
        $adminId = \Auth::guard('aurum')->id() ?? 1;
        
        $result = $service->addReply((int)$id, $adminId, 'admin', $validated['message'], $isInternal);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', $isInternal ? 'Internal note added' : 'Reply sent');
    }
    
    public function updateStatus(Request $request, $id, SupportTicketService $service)
    {
        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,awaiting_user,resolved,closed',
        ]);
        
        $adminId = \Auth::guard('aurum')->id() ?? 1;
        $service->updateStatus((int)$id, $validated['status'], $adminId);
        
        return back()->with('success', 'Status updated to ' . $validated['status']);
    }
}
