<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class SupportTicketService
{
    /**
     * Create new ticket
     */
    public function createTicket(int $userId, array $data): array
    {
        $validated = [
            'subject' => $data['subject'] ?? null,
            'category' => $data['category'] ?? 'other',
            'priority' => $data['priority'] ?? 'medium',
            'related_type' => $data['related_type'] ?? null,
            'related_id' => $data['related_id'] ?? null,
        ];
        
        if (empty($validated['subject']) || empty($data['message'])) {
            return ['error' => 'Subject and message required'];
        }
        
        DB::beginTransaction();
        try {
            $reference = 'TKT' . strtoupper(Str::random(10));
            
            $ticketId = DB::table('aurum_support_tickets')->insertGetId([
                'reference' => $reference,
                'aurum_user_id' => $userId,
                'subject' => $validated['subject'],
                'category' => $validated['category'],
                'priority' => $validated['priority'],
                'status' => 'open',
                'related_type' => $validated['related_type'],
                'related_id' => $validated['related_id'],
                'user_message_count' => 1,
                'admin_message_count' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Add initial message
            DB::table('aurum_support_messages')->insert([
                'ticket_id' => $ticketId,
                'sender_user_id' => $userId,
                'sender_role' => 'user',
                'message' => $data['message'],
                'is_read_by_user' => true,
                'is_read_by_admin' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            AuditLogService::log('ticket.created', [
                'category' => 'user',
                'target_type' => 'support_ticket',
                'target_id' => $ticketId,
                'target_name' => $validated['subject'],
                'description' => 'Ticket created · ' . $reference,
                'severity' => $validated['priority'] === 'urgent' ? 'critical' : 'info',
            ]);
            
            DB::commit();
            
            return [
                'success' => true,
                'ticket_id' => $ticketId,
                'reference' => $reference,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Add reply to ticket
     */
    public function addReply(int $ticketId, int $userId, string $role, string $message, bool $isInternalNote = false): array
    {
        $ticket = DB::table('aurum_support_tickets')->find($ticketId);
        if (!$ticket) return ['error' => 'Ticket not found'];
        if (in_array($ticket->status, ['closed'])) return ['error' => 'Ticket is closed'];
        
        DB::beginTransaction();
        try {
            // Add message
            DB::table('aurum_support_messages')->insert([
                'ticket_id' => $ticketId,
                'sender_user_id' => $userId,
                'sender_role' => $role,
                'message' => $message,
                'is_internal_note' => $isInternalNote,
                'is_read_by_user' => $role === 'user',
                'is_read_by_admin' => $role === 'admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Update ticket
            $updates = ['updated_at' => now()];
            
            if (!$isInternalNote) {
                if ($role === 'admin') {
                    $updates['admin_message_count'] = DB::raw('admin_message_count + 1');
                    if (!$ticket->first_response_at) {
                        $updates['first_response_at'] = now();
                    }
                    if ($ticket->status === 'open') {
                        $updates['status'] = 'awaiting_user';
                    }
                } else {
                    $updates['user_message_count'] = DB::raw('user_message_count + 1');
                    if ($ticket->status === 'awaiting_user' || $ticket->status === 'resolved') {
                        $updates['status'] = 'open';
                    }
                }
            }
            
            DB::table('aurum_support_tickets')
                ->where('id', $ticketId)
                ->update($updates);
            
            DB::commit();
            return ['success' => true];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Update ticket status
     */
    public function updateStatus(int $ticketId, string $status, ?int $assignedTo = null): array
    {
        $validStatuses = ['open', 'in_progress', 'awaiting_user', 'resolved', 'closed'];
        if (!in_array($status, $validStatuses)) return ['error' => 'Invalid status'];
        
        $updates = [
            'status' => $status,
            'updated_at' => now(),
        ];
        
        if ($assignedTo) $updates['assigned_to'] = $assignedTo;
        if ($status === 'resolved') $updates['resolved_at'] = now();
        if ($status === 'closed') $updates['closed_at'] = now();
        
        DB::table('aurum_support_tickets')
            ->where('id', $ticketId)
            ->update($updates);
        
        AuditLogService::log('ticket.status_changed', [
            'category' => 'user',
            'target_type' => 'support_ticket',
            'target_id' => $ticketId,
            'new_values' => ['status' => $status],
            'description' => 'Status changed to ' . $status,
            'severity' => 'info',
        ]);
        
        return ['success' => true];
    }
    
    /**
     * Get tickets with filters
     */
    public function getTickets(array $filters = [], int $limit = 50): array
    {
        $query = DB::table('aurum_support_tickets')
            ->leftJoin('aurum_users', 'aurum_support_tickets.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_support_tickets.*',
                'aurum_users.name as user_name',
                'aurum_users.email as user_email'
            )
            ->orderBy('aurum_support_tickets.id', 'desc');
        
        if (!empty($filters['user_id'])) {
            $query->where('aurum_support_tickets.aurum_user_id', $filters['user_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('aurum_support_tickets.status', $filters['status']);
        }
        if (!empty($filters['priority'])) {
            $query->where('aurum_support_tickets.priority', $filters['priority']);
        }
        if (!empty($filters['category'])) {
            $query->where('aurum_support_tickets.category', $filters['category']);
        }
        
        return $query->limit($limit)->get()->toArray();
    }
    
    /**
     * Get ticket with messages
     */
    public function getTicketWithMessages(int $ticketId): ?object
    {
        $ticket = DB::table('aurum_support_tickets')
            ->leftJoin('aurum_users', 'aurum_support_tickets.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_support_tickets.*',
                'aurum_users.name as user_name',
                'aurum_users.email as user_email'
            )
            ->where('aurum_support_tickets.id', $ticketId)
            ->first();
        
        if (!$ticket) return null;
        
        $ticket->messages = DB::table('aurum_support_messages')
            ->leftJoin('aurum_users', 'aurum_support_messages.sender_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_support_messages.*',
                'aurum_users.name as sender_name'
            )
            ->where('ticket_id', $ticketId)
            ->orderBy('created_at', 'asc')
            ->get();
        
        return $ticket;
    }
    
    /**
     * Stats
     */
    public function getStats(): array
    {
        return [
            'total' => DB::table('aurum_support_tickets')->count(),
            'open' => DB::table('aurum_support_tickets')->where('status', 'open')->count(),
            'in_progress' => DB::table('aurum_support_tickets')->where('status', 'in_progress')->count(),
            'awaiting_user' => DB::table('aurum_support_tickets')->where('status', 'awaiting_user')->count(),
            'resolved_today' => DB::table('aurum_support_tickets')
                ->where('status', 'resolved')
                ->whereDate('resolved_at', today())->count(),
            'urgent_open' => DB::table('aurum_support_tickets')
                ->where('priority', 'urgent')
                ->whereNotIn('status', ['resolved', 'closed'])->count(),
        ];
    }
}
