<?php

namespace App\Services;

use App\Models\School;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketReply;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class HelpDeskService
{
    /** @var array<string, list<string>> */
    private const TRANSITIONS = [
        SupportTicket::STATUS_OPEN => [SupportTicket::STATUS_IN_PROGRESS, SupportTicket::STATUS_WAITING, SupportTicket::STATUS_RESOLVED, SupportTicket::STATUS_CLOSED],
        SupportTicket::STATUS_IN_PROGRESS => [SupportTicket::STATUS_WAITING, SupportTicket::STATUS_RESOLVED, SupportTicket::STATUS_CLOSED],
        SupportTicket::STATUS_WAITING => [SupportTicket::STATUS_IN_PROGRESS, SupportTicket::STATUS_RESOLVED, SupportTicket::STATUS_CLOSED],
        SupportTicket::STATUS_RESOLVED => [SupportTicket::STATUS_IN_PROGRESS, SupportTicket::STATUS_CLOSED],
        SupportTicket::STATUS_CLOSED => [SupportTicket::STATUS_OPEN],
    ];

    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createTicket(School $school, array $data, ?User $requester = null): SupportTicket
    {
        $requesterId = $data['requester_id'] ?? $requester?->getKey();
        $this->assertUserBelongs($school, $requesterId);
        $assigneeId = $data['assignee_id'] ?? null;
        $this->assertUserBelongs($school, $assigneeId);

        $ticket = SupportTicket::create([
            'tenant_id' => $school->tenant_id,
            'school_id' => $school->getKey(),
            'ticket_number' => $this->nextTicketNumber($school),
            'requester_id' => $requesterId,
            'assignee_id' => $assigneeId,
            'subject' => trim((string) $data['subject']),
            'description' => trim((string) $data['description']),
            'category' => $data['category'] ?? 'general',
            'priority' => $data['priority'] ?? 'normal',
            'status' => SupportTicket::STATUS_OPEN,
            'last_reply_at' => now(),
        ]);
        $this->audit->record($school, 'help_desk.ticket.created', SupportTicket::class, $ticket->getKey(), [
            'ticket_number' => $ticket->ticket_number,
            'category' => $ticket->category,
            'priority' => $ticket->priority,
        ]);

        return $ticket;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateTicket(School $school, SupportTicket $ticket, array $data): SupportTicket
    {
        $this->assertSchool($school, $ticket);
        abort_unless($ticket->status !== SupportTicket::STATUS_CLOSED, 422, 'A closed ticket cannot be updated; reopen it first.');
        if (array_key_exists('assignee_id', $data)) {
            $this->assertUserBelongs($school, $data['assignee_id']);
        }
        if (array_key_exists('requester_id', $data)) {
            $this->assertUserBelongs($school, $data['requester_id']);
        }
        unset($data['status'], $data['closed_at'], $data['resolved_at'], $data['ticket_number'], $data['tenant_id'], $data['school_id']);
        $ticket->update($data);
        $this->audit->record($school, 'help_desk.ticket.updated', SupportTicket::class, $ticket->getKey());

        return $ticket->refresh();
    }

    public function assignTicket(School $school, SupportTicket $ticket, ?int $assigneeId): SupportTicket
    {
        $this->assertSchool($school, $ticket);
        $this->assertUserBelongs($school, $assigneeId);
        $ticket->update(['assignee_id' => $assigneeId]);
        $this->audit->record($school, 'help_desk.ticket.assigned', SupportTicket::class, $ticket->getKey(), [
            'assignee_id' => $assigneeId,
        ]);

        return $ticket->refresh();
    }

    public function transitionTicket(School $school, SupportTicket $ticket, string $status, ?string $resolutionNotes = null): SupportTicket
    {
        $this->assertSchool($school, $ticket);
        abort_unless(in_array($status, SupportTicket::STATUSES, true), 422, 'Unknown ticket status.');
        $allowed = self::TRANSITIONS[$ticket->status] ?? [];
        abort_unless(in_array($status, $allowed, true), 422, "A ticket cannot move from {$ticket->status} to {$status}.");

        if ($status === SupportTicket::STATUS_RESOLVED) {
            abort_if(trim((string) ($resolutionNotes ?? $ticket->resolution_notes ?? '')) === '', 422, 'Resolution notes are required to resolve a ticket.');
        }

        $updates = ['status' => $status];
        if ($resolutionNotes !== null && $resolutionNotes !== '') {
            $updates['resolution_notes'] = $resolutionNotes;
        }
        if ($status === SupportTicket::STATUS_RESOLVED) {
            $updates['resolved_at'] = now();
            $updates['closed_at'] = null;
        }
        if ($status === SupportTicket::STATUS_CLOSED) {
            $updates['closed_at'] = now();
        }
        if ($status === SupportTicket::STATUS_OPEN) {
            $updates['closed_at'] = null;
            $updates['resolved_at'] = null;
        }
        if ($ticket->status === SupportTicket::STATUS_RESOLVED && $status === SupportTicket::STATUS_IN_PROGRESS) {
            $updates['resolved_at'] = null;
        }
        $ticket->update($updates);
        $this->audit->record($school, 'help_desk.ticket.'.$status, SupportTicket::class, $ticket->getKey());

        return $ticket->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addReply(School $school, SupportTicket $ticket, User $author, array $data): SupportTicketReply
    {
        $this->assertSchool($school, $ticket);
        abort_unless($ticket->status !== SupportTicket::STATUS_CLOSED, 422, 'A closed ticket cannot receive replies; reopen it first.');

        return DB::transaction(function () use ($school, $ticket, $author, $data): SupportTicketReply {
            $reply = SupportTicketReply::create([
                'support_ticket_id' => $ticket->getKey(),
                'author_id' => $author->getKey(),
                'body' => trim((string) $data['body']),
                'is_internal' => (bool) ($data['is_internal'] ?? false),
            ]);

            $updates = ['last_reply_at' => now()];
            if ($ticket->status === SupportTicket::STATUS_RESOLVED) {
                $updates['status'] = SupportTicket::STATUS_IN_PROGRESS;
                $updates['resolved_at'] = null;
            }
            $ticket->update($updates);
            $this->audit->record($school, 'help_desk.ticket.reply_added', SupportTicketReply::class, $reply->getKey(), [
                'support_ticket_id' => $ticket->getKey(),
                'is_internal' => $reply->is_internal,
            ]);

            return $reply;
        });
    }

    public function addAttachment(School $school, SupportTicket $ticket, User $uploader, UploadedFile $file, ?int $replyId = null): SupportTicketAttachment
    {
        $this->assertSchool($school, $ticket);
        abort_unless($ticket->status !== SupportTicket::STATUS_CLOSED, 422, 'A closed ticket cannot receive attachments; reopen it first.');

        if ($replyId !== null) {
            abort_unless(
                SupportTicketReply::query()->where('support_ticket_id', $ticket->getKey())->whereKey($replyId)->exists(),
                422,
                'The reply does not belong to this ticket.'
            );
        }

        $path = $file->store('ticket-attachments/'.$ticket->getKey(), 'public');
        try {
            $attachment = DB::transaction(function () use ($school, $ticket, $uploader, $file, $replyId, $path): SupportTicketAttachment {
                $attachment = SupportTicketAttachment::create([
                    'support_ticket_id' => $ticket->getKey(),
                    'support_ticket_reply_id' => $replyId,
                    'uploaded_by' => $uploader->getKey(),
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getClientMimeType() ?: $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
                $this->audit->record($school, 'help_desk.ticket.attachment_added', SupportTicketAttachment::class, $attachment->getKey(), [
                    'support_ticket_id' => $ticket->getKey(),
                    'file_name' => $attachment->file_name,
                ]);

                return $attachment;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        return $attachment;
    }

    public function deleteTicket(School $school, SupportTicket $ticket): void
    {
        $this->assertSchool($school, $ticket);
        foreach ($ticket->attachments()->get() as $attachment) {
            Storage::disk('public')->delete($attachment->file_path);
        }
        $ticket->delete();
        $this->audit->record($school, 'help_desk.ticket.deleted', SupportTicket::class, $ticket->getKey());
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardStats(School $school): array
    {
        $base = fn () => SupportTicket::query()->where('school_id', $school->getKey());

        return [
            'tickets_total' => $base()->count(),
            'tickets_open' => $base()->whereIn('status', [SupportTicket::STATUS_OPEN, SupportTicket::STATUS_IN_PROGRESS, SupportTicket::STATUS_WAITING])->count(),
            'tickets_urgent_open' => $base()->where('priority', 'urgent')->whereIn('status', [SupportTicket::STATUS_OPEN, SupportTicket::STATUS_IN_PROGRESS, SupportTicket::STATUS_WAITING])->count(),
            'tickets_unassigned' => $base()->whereNull('assignee_id')->whereIn('status', [SupportTicket::STATUS_OPEN, SupportTicket::STATUS_IN_PROGRESS])->count(),
            'tickets_resolved_today' => $base()->where('status', SupportTicket::STATUS_RESOLVED)->whereDate('resolved_at', now()->toDateString())->count(),
            'replies_total' => SupportTicketReply::query()->whereHas('ticket', fn ($query) => $query->where('school_id', $school->getKey()))->count(),
        ];
    }

    private function nextTicketNumber(School $school): string
    {
        $prefix = 'TKT-'.now()->year.'-';
        $next = (int) SupportTicket::query()
            ->where('school_id', $school->getKey())
            ->where('ticket_number', 'like', $prefix.'%')
            ->count() + 1;

        do {
            $number = $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $exists = SupportTicket::query()->where('school_id', $school->getKey())->where('ticket_number', $number)->exists();
            $next++;
        } while ($exists);

        return $number;
    }

    private function assertUserBelongs(School $school, mixed $userId): void
    {
        if ($userId === null || $userId === '') {
            return;
        }
        abort_unless(User::query()->where('school_id', $school->getKey())->whereKey($userId)->exists(), 422, 'The user does not belong to this school.');
    }

    private function assertSchool(School $school, SupportTicket $ticket): void
    {
        abort_unless((int) $ticket->school_id === (int) $school->getKey(), 404);
    }
}
