<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\SupportTicket;
use App\Services\HelpDeskService;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HelpDeskController extends Controller
{
    public function __construct(
        private readonly HelpDeskService $helpDesk,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function storeTicket(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->ticketRules($school));
        $this->helpDesk->createTicket($school, $data, $request->user());

        return back()->with('status', 'Ticket created.');
    }

    public function updateTicket(Request $request, int $ticket): RedirectResponse
    {
        $school = $this->school();
        $model = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($ticket)->firstOrFail();
        $data = $request->validate($this->ticketRules($school, updating: true));
        $this->helpDesk->updateTicket($school, $model, $data);

        return back()->with('status', 'Ticket updated.');
    }

    public function assignTicket(Request $request, int $ticket): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'assignee_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
        ]);
        $model = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($ticket)->firstOrFail();
        $this->helpDesk->assignTicket($school, $model, $data['assignee_id'] ?? null);

        return back()->with('status', 'Ticket assignee updated.');
    }

    public function transitionTicket(Request $request, int $ticket): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'status' => ['required', Rule::in(SupportTicket::STATUSES)],
            'resolution_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $model = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($ticket)->firstOrFail();
        $this->helpDesk->transitionTicket($school, $model, $data['status'], $data['resolution_notes'] ?? null);

        return back()->with('status', 'Ticket status updated.');
    }

    public function destroyTicket(Request $request, int $ticket): RedirectResponse
    {
        $school = $this->school();
        $model = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($ticket)->firstOrFail();
        $this->helpDesk->deleteTicket($school, $model);

        return back()->with('status', 'Ticket deleted.');
    }

    public function storeReply(Request $request, int $ticket): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
            'is_internal' => ['sometimes', 'boolean'],
        ]);
        $model = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($ticket)->firstOrFail();
        $this->helpDesk->addReply($school, $model, $request->user(), $data);

        return back()->with('status', 'Reply added.');
    }

    public function storeAttachment(Request $request, int $ticket): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'support_ticket_reply_id' => ['nullable', 'integer', 'exists:support_ticket_replies,id'],
        ], ['file.max' => 'The attachment may not be larger than 10 MB.']);
        $model = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($ticket)->firstOrFail();
        $this->helpDesk->addAttachment($school, $model, $request->user(), $data['file'], $data['support_ticket_reply_id'] ?? null);

        return back()->with('status', 'Attachment added.');
    }

    /**
     * @return array<string, mixed>
     */
    private function ticketRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'subject' => [$required, 'string', 'max:180'],
            'description' => [$required, 'string', 'max:10000'],
            'category' => ['sometimes', 'string', 'max:60'],
            'priority' => ['sometimes', Rule::in(SupportTicket::PRIORITIES)],
            'requester_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'assignee_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
        ];
    }

    private function school(): School
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before using help desk.');

        return $school;
    }
}
