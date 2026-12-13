<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketReply;
use App\Services\HelpDeskService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HelpDeskManagementController extends Controller
{
    public function __construct(private readonly HelpDeskService $helpDesk) {}

    public function dashboard(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $this->helpDesk->dashboardStats($school)]);
    }

    public function tickets(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = SupportTicket::query()->where('school_id', $school->getKey())->with(['requester', 'assignee'])->withCount(['replies', 'attachments'])->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority')->toString());
        }
        if ($request->filled('assignee_id')) {
            $query->where('assignee_id', $request->integer('assignee_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function showTicket(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $ticket = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $ticket->load(['requester', 'assignee', 'replies.author', 'attachments.uploader'])]);
    }

    public function storeTicket(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->ticketRules($school));

        return response()->json(['data' => $this->helpDesk->createTicket($school, $data, $request->user())->load(['requester', 'assignee'])], 201);
    }

    public function updateTicket(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $ticket = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->ticketRules($school, updating: true));

        return response()->json(['data' => $this->helpDesk->updateTicket($school, $ticket, $data)->load(['requester', 'assignee'])]);
    }

    public function assignTicket(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'assignee_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
        ]);
        $ticket = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->helpDesk->assignTicket($school, $ticket, $data['assignee_id'] ?? null)->load(['requester', 'assignee'])]);
    }

    public function transitionTicket(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'status' => ['required', Rule::in(SupportTicket::STATUSES)],
            'resolution_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $ticket = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->helpDesk->transitionTicket($school, $ticket, $data['status'], $data['resolution_notes'] ?? null)->load(['requester', 'assignee'])]);
    }

    public function destroyTicket(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $ticket = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $this->helpDesk->deleteTicket($school, $ticket);

        return response()->json(['data' => ['deleted' => true]]);
    }

    public function replies(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $ticket = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $ticket->replies()->with('author')->oldest()->paginate($this->perPage($request))]);
    }

    public function storeReply(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
            'is_internal' => ['sometimes', 'boolean'],
        ]);
        $ticket = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->helpDesk->addReply($school, $ticket, $request->user(), $data)->load('author')], 201);
    }

    public function attachments(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $ticket = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $ticket->attachments()->with('uploader')->latest()->paginate($this->perPage($request))]);
    }

    public function storeAttachment(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'support_ticket_reply_id' => ['nullable', 'integer', 'exists:support_ticket_replies,id'],
        ], ['file.max' => 'The attachment may not be larger than 10 MB.']);
        $ticket = SupportTicket::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        $attachment = $this->helpDesk->addAttachment($school, $ticket, $request->user(), $data['file'], $data['support_ticket_reply_id'] ?? null);

        return response()->json(['data' => $attachment->load('uploader')], 201);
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

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');

        if ($request->user()?->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage help desk tickets.');

        return $tenant->schools()->firstOrFail();
    }

    private function perPage(Request $request): int
    {
        return max(1, min(100, $request->integer('per_page', 25)));
    }
}
