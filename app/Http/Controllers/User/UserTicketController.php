<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\SupportTicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserTicketController extends Controller
{
    private function userId(): int
    {
        return \Auth::guard('aurum')->id() ?? 0;
    }
    
    public function index(SupportTicketService $service)
    {
        $tickets = $service->getTickets(['user_id' => $this->userId()]);
        return view('app.user.tickets.index', compact('tickets'));
    }
    
    public function create()
    {
        return view('app.user.tickets.create');
    }
    
    public function store(Request $request, SupportTicketService $service)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:300',
            'category' => 'required|in:kyc,wallet,trade,p2p,deposit,withdrawal,technical,account,compliance,other',
            'priority' => 'required|in:low,medium,high,urgent',
            'message' => 'required|string|max:5000',
        ]);
        
        $result = $service->createTicket($this->userId(), $validated);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']])->withInput();
        }
        
        return redirect()->route('app.user.tickets.show', $result['ticket_id'])
            ->with('success', 'Ticket created · ' . $result['reference']);
    }
    
    public function show($id, SupportTicketService $service)
    {
        $ticket = $service->getTicketWithMessages((int)$id);
        if (!$ticket || $ticket->aurum_user_id !== $this->userId()) {
            return redirect()->route('app.user.tickets')->withErrors(['error' => 'Ticket not found']);
        }
        
        // Mark admin messages as read
        DB::table('aurum_support_messages')
            ->where('ticket_id', $id)
            ->where('sender_role', 'admin')
            ->where('is_internal_note', false)
            ->update(['is_read_by_user' => true, 'read_at' => now()]);
        
        return view('app.user.tickets.show', compact('ticket'));
    }
    
    public function reply(Request $request, $id, SupportTicketService $service)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:5000',
        ]);
        
        $ticket = DB::table('aurum_support_tickets')->find($id);
        if (!$ticket || $ticket->aurum_user_id !== $this->userId()) {
            return back()->withErrors(['error' => 'Ticket not found']);
        }
        
        $result = $service->addReply((int)$id, $this->userId(), 'user', $validated['message']);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', 'Reply posted');
    }
    
    public function close($id, SupportTicketService $service)
    {
        $ticket = DB::table('aurum_support_tickets')->find($id);
        if (!$ticket || $ticket->aurum_user_id !== $this->userId()) {
            return back()->withErrors(['error' => 'Ticket not found']);
        }
        
        $service->updateStatus((int)$id, 'closed');
        return back()->with('success', 'Ticket closed');
    }
}
