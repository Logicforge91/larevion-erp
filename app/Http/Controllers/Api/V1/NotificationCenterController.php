<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Models\NotificationDeliveryLog;
use App\Services\NotificationCenterService;
use App\Support\ApiResponse;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationCenterController extends Controller
{
    use RespondsWithApi;

    public function __construct(private readonly NotificationCenterService $notifications) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = $user->notifications()->latest();
        $status = $request->string('status')->toString();

        if ($status === 'unread') {
            $query->whereNull('read_at');
        } elseif ($status === 'read') {
            $query->whereNotNull('read_at');
        }

        $paginator = $query->paginate($this->apiPerPage($request));

        return $this->success(
            array_map(fn (DatabaseNotification $notification): array => $this->notificationData($notification), $paginator->items()),
            meta: array_merge(ApiResponse::paginationMeta($paginator), [
                'unread_count' => $user->unreadNotifications()->count(),
            ]),
        );
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return $this->success($this->notificationData($notification->fresh()), 'Notification marked as read.');
    }

    public function markUnread(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->forceFill(['read_at' => null])->save();

        return $this->success($this->notificationData($notification->fresh()), 'Notification marked as unread.');
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $this->successMessage('All notifications marked as read.');
    }

    public function preferences(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->success([
            'channels' => $this->notifications->channels(),
            'categories' => $this->notifications->categories(),
            'preferences' => $this->notifications->preferencesFor($user),
        ]);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $data = $request->validate([
            'notification_preferences' => ['required', 'array'],
            'notification_preferences.*' => ['array'],
            'notification_preferences.*.*' => ['boolean'],
        ]);
        $this->notifications->updatePreferences($request->user(), $data['notification_preferences']);

        return $this->preferences($request);
    }

    public function deliveryLogs(Request $request, TenantContext $context): JsonResponse
    {
        $query = NotificationDeliveryLog::query()
            ->where('user_id', $request->user()->getKey())
            ->latest();
        if ($context->id() === null) {
            $query = NotificationDeliveryLog::query()
                ->withoutGlobalScopes()
                ->whereNull('tenant_id')
                ->where('user_id', $request->user()->getKey())
                ->latest();
        }
        if ($request->filled('channel')) {
            $query->where('channel', $request->string('channel')->toString());
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return $this->paginatedResponse($query->paginate($this->apiPerPage($request)), fn (NotificationDeliveryLog $log): array => $log->toArray());
    }

    /** @return array<string, mixed> */
    private function notificationData(DatabaseNotification $notification): array
    {
        $data = is_array($notification->data) ? $notification->data : [];

        return [
            'id' => $notification->getKey(),
            'type' => $notification->type,
            'title' => $data['title'] ?? $notification->type,
            'message' => $data['message'] ?? null,
            'subject' => $data['subject'] ?? null,
            'category' => $data['category'] ?? 'general',
            'action_url' => $data['action_url'] ?? null,
            'action_label' => $data['action_label'] ?? null,
            'data' => is_array($data['data'] ?? null) ? $data['data'] : [],
            'read_at' => $notification->read_at,
            'created_at' => $notification->created_at,
        ];
    }
}
