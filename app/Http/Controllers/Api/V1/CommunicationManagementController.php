<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\CommunicationMessage;
use App\Models\MessageDelivery;
use App\Models\MessageTemplate;
use App\Models\NotificationDeliveryLog;
use App\Models\School;
use App\Services\CommunicationService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommunicationManagementController extends Controller
{
    use RespondsWithApi;

    public function __construct(private readonly CommunicationService $communication) {}

    public function dashboard(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $this->communication->dashboardStats($school)]);
    }

    public function recipientPreview(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['audience' => ['sometimes', Rule::in(Announcement::AUDIENCES)]]);

        return response()->json(['data' => $this->communication->recipientPreview($school, $data['audience'] ?? 'all')]);
    }

    public function announcements(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = Announcement::query()->where('school_id', $school->getKey())->with('creator')->latest('published_at')->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('audience')) {
            $query->where('audience', $request->string('audience')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeAnnouncement(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->announcementRules());

        return response()->json(['data' => $this->communication->createAnnouncement($school, $data, $request->user())->load('creator')], 201);
    }

    public function updateAnnouncement(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $announcement = Announcement::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->announcementRules(updating: true));

        return response()->json(['data' => $this->communication->updateAnnouncement($school, $announcement, $data)->load('creator')]);
    }

    public function publishAnnouncement(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $announcement = Announcement::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->communication->publishAnnouncement($school, $announcement)->load('creator')]);
    }

    public function archiveAnnouncement(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $announcement = Announcement::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->communication->archiveAnnouncement($school, $announcement)->load('creator')]);
    }

    public function templates(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = MessageTemplate::query()->where('school_id', $school->getKey())->with('creator')->orderBy('name');
        if ($request->filled('channel')) {
            $query->where('channel', $request->string('channel')->toString());
        }
        if ($request->filled('active')) {
            $query->where('is_active', $request->boolean('active'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeTemplate(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->templateRules($school));

        return response()->json(['data' => $this->communication->createTemplate($school, $data, $request->user())->load('creator')], 201);
    }

    public function updateTemplate(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $template = MessageTemplate::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->templateRules($school, updating: true, templateId: $id));

        return response()->json(['data' => $this->communication->updateTemplate($school, $template, $data)->load('creator')]);
    }

    public function messages(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = CommunicationMessage::query()->where('school_id', $school->getKey())->with(['template', 'sender'])->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('channel')) {
            $query->where('channel', $request->string('channel')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeMessage(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->messageRules($school));
        $message = $this->communication->createMessage($school, $data, $request->user());

        return response()->json(['data' => $message->load(['template', 'sender'])], 201);
    }

    public function sendMessage(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $message = CommunicationMessage::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->communication->sendMessage($school, $message)->load(['template', 'sender', 'deliveries'])]);
    }

    public function scheduleMessage(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['scheduled_at' => ['required', 'date']]);
        $message = CommunicationMessage::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->communication->scheduleMessage($school, $message, $data['scheduled_at'])->load(['template', 'sender'])]);
    }

    public function cancelMessage(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $message = CommunicationMessage::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->communication->cancelMessage($school, $message)->load(['template', 'sender'])]);
    }

    public function dispatchDue(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => ['dispatched' => $this->communication->dispatchDueMessages($school)]]);
    }

    public function deliveries(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = MessageDelivery::query()->where('school_id', $school->getKey())->with(['message', 'recipientUser', 'recipientStudent'])->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('channel')) {
            $query->where('channel', $request->string('channel')->toString());
        }
        if ($request->filled('message_id')) {
            $query->where('communication_message_id', $request->integer('message_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function notificationDeliveryLogs(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = NotificationDeliveryLog::query()
            ->where('tenant_id', $context->id())
            ->where('school_id', $school->getKey())
            ->with('user')
            ->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('channel')) {
            $query->where('channel', $request->string('channel')->toString());
        }
        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function inbox(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $user = $request->user();
        abort_unless($user, 401);

        $query = MessageDelivery::query()->where('school_id', $school->getKey())
            ->where('recipient_user_id', $user->getKey())
            ->with('message')->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function markDeliveryRead(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $delivery = MessageDelivery::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->communication->markDeliveryRead($school, $delivery)->load(['message', 'recipientUser'])]);
    }

    /**
     * @return array<string, mixed>
     */
    private function announcementRules(bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'title' => [$required, 'string', 'max:180'],
            'body' => [$required, 'string', 'max:10000'],
            'audience' => ['sometimes', Rule::in(Announcement::AUDIENCES)],
            'status' => ['sometimes', Rule::in([Announcement::STATUS_DRAFT, Announcement::STATUS_PUBLISHED])],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function templateRules(School $school, bool $updating = false, ?int $templateId = null): array
    {
        $required = $updating ? 'sometimes' : 'required';
        $unique = Rule::unique('message_templates', 'name')->where('school_id', $school->getKey());
        if ($templateId !== null) {
            $unique->ignore($templateId);
        }

        return [
            'name' => [$required, 'string', 'max:120', $unique],
            'channel' => ['sometimes', Rule::in(MessageTemplate::CHANNELS)],
            'subject' => ['nullable', 'string', 'max:180'],
            'body' => [$required, 'string', 'max:10000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function messageRules(School $school): array
    {
        return [
            'message_template_id' => ['nullable', 'integer', Rule::exists('message_templates', 'id')->where('school_id', $school->getKey())],
            'subject' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:10000'],
            'channel' => ['sometimes', Rule::in(CommunicationMessage::CHANNELS)],
            'audience' => ['sometimes', Rule::in(CommunicationMessage::AUDIENCES)],
        ];
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');

        if ($request->user()?->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage communications.');

        return $tenant->schools()->firstOrFail();
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request);
    }
}
