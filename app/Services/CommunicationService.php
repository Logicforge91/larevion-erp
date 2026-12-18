<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\CommunicationMessage;
use App\Models\MessageDelivery;
use App\Models\MessageTemplate;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CommunicationService
{
    /** @var list<string> */
    private const STAFF_ROLES = ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin', 'school_owner'];

    public function __construct(
        private readonly AuditService $audit,
        private readonly NotificationCenterService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createAnnouncement(School $school, array $data, ?User $createdBy = null): Announcement
    {
        $status = $data['status'] ?? Announcement::STATUS_DRAFT;

        $announcement = Announcement::create([
            'school_id' => $school->getKey(),
            'title' => trim((string) $data['title']),
            'body' => trim((string) $data['body']),
            'audience' => $data['audience'] ?? 'all',
            'status' => $status,
            'published_at' => $status === Announcement::STATUS_PUBLISHED ? now() : null,
            'created_by' => $createdBy?->getKey(),
        ]);
        $this->audit->record($school, 'communication.announcement.created', Announcement::class, $announcement->getKey());

        return $announcement;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateAnnouncement(School $school, Announcement $announcement, array $data): Announcement
    {
        $this->assertSchool($school, $announcement);
        abort_unless($announcement->status !== Announcement::STATUS_ARCHIVED, 422, 'An archived announcement cannot be updated.');
        unset($data['status'], $data['published_at']);
        $announcement->update($data);
        $this->audit->record($school, 'communication.announcement.updated', Announcement::class, $announcement->getKey());

        return $announcement->refresh();
    }

    public function publishAnnouncement(School $school, Announcement $announcement): Announcement
    {
        $this->assertSchool($school, $announcement);
        abort_unless($announcement->status === Announcement::STATUS_DRAFT, 422, 'Only a draft announcement can be published.');

        $announcement->update([
            'status' => Announcement::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
        $this->audit->record($school, 'communication.announcement.published', Announcement::class, $announcement->getKey());

        return $announcement->refresh();
    }

    public function archiveAnnouncement(School $school, Announcement $announcement): Announcement
    {
        $this->assertSchool($school, $announcement);
        abort_unless($announcement->status === Announcement::STATUS_PUBLISHED, 422, 'Only a published announcement can be archived.');

        $announcement->update(['status' => Announcement::STATUS_ARCHIVED]);
        $this->audit->record($school, 'communication.announcement.archived', Announcement::class, $announcement->getKey());

        return $announcement->refresh();
    }

    /**
     * @return array<string, int|string>
     */
    public function recipientPreview(School $school, string $audience): array
    {
        abort_unless(in_array($audience, Announcement::AUDIENCES, true), 422, 'Unknown audience.');

        $students = Student::query()->where('school_id', $school->getKey())->where('status', 'active')->count();
        $parents = User::query()->where('school_id', $school->getKey())->where('role', 'parent')->where('is_active', true)->count();
        $staff = User::query()->where('school_id', $school->getKey())->whereIn('role', self::STAFF_ROLES)->where('is_active', true)->count();
        $teachers = User::query()->where('school_id', $school->getKey())->where('role', 'teacher')->where('is_active', true)->count();

        $total = match ($audience) {
            'students' => $students,
            'parents' => $parents,
            'staff' => $staff,
            'teachers' => $teachers,
            default => $students + $parents + $staff,
        };

        return [
            'audience' => $audience,
            'students' => $students,
            'parents' => $parents,
            'staff' => $staff,
            'teachers' => $teachers,
            'total' => $total,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createTemplate(School $school, array $data, ?User $createdBy = null): MessageTemplate
    {
        $template = MessageTemplate::create([
            'school_id' => $school->getKey(),
            'name' => trim((string) $data['name']),
            'channel' => $data['channel'] ?? 'in_app',
            'subject' => $data['subject'] ?? null,
            'body' => trim((string) $data['body']),
            'is_active' => $data['is_active'] ?? true,
            'created_by' => $createdBy?->getKey(),
        ]);
        $this->audit->record($school, 'communication.template.created', MessageTemplate::class, $template->getKey());

        return $template;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateTemplate(School $school, MessageTemplate $template, array $data): MessageTemplate
    {
        $this->assertSchool($school, $template);
        $template->update($data);
        $this->audit->record($school, 'communication.template.updated', MessageTemplate::class, $template->getKey());

        return $template->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createMessage(School $school, array $data, ?User $sender = null): CommunicationMessage
    {
        if (! empty($data['message_template_id'])) {
            $template = MessageTemplate::query()->where('school_id', $school->getKey())->whereKey($data['message_template_id'])->first();
            abort_unless($template && $template->is_active, 422, 'The template is inactive or does not belong to this school.');
        }

        $message = CommunicationMessage::create([
            'school_id' => $school->getKey(),
            'message_template_id' => $data['message_template_id'] ?? null,
            'subject' => trim((string) $data['subject']),
            'body' => trim((string) $data['body']),
            'channel' => $data['channel'] ?? 'in_app',
            'audience' => $data['audience'] ?? 'all',
            'status' => CommunicationMessage::STATUS_DRAFT,
            'sender_id' => $sender?->getKey(),
        ]);
        $this->audit->record($school, 'communication.message.created', CommunicationMessage::class, $message->getKey());

        return $message;
    }

    public function scheduleMessage(School $school, CommunicationMessage $message, string $scheduledAt): CommunicationMessage
    {
        $this->assertSchool($school, $message);
        abort_unless($message->status === CommunicationMessage::STATUS_DRAFT, 422, 'Only a draft message can be scheduled.');
        abort_if(strtotime($scheduledAt) <= time(), 422, 'Scheduled time must be in the future.');

        $message->update([
            'status' => CommunicationMessage::STATUS_SCHEDULED,
            'scheduled_at' => $scheduledAt,
        ]);
        $this->audit->record($school, 'communication.message.scheduled', CommunicationMessage::class, $message->getKey());

        return $message->refresh();
    }

    public function cancelMessage(School $school, CommunicationMessage $message): CommunicationMessage
    {
        $this->assertSchool($school, $message);
        abort_unless(in_array($message->status, [CommunicationMessage::STATUS_DRAFT, CommunicationMessage::STATUS_SCHEDULED], true), 422, 'Only a draft or scheduled message can be cancelled.');

        $message->update(['status' => CommunicationMessage::STATUS_CANCELLED]);
        $this->audit->record($school, 'communication.message.cancelled', CommunicationMessage::class, $message->getKey());

        return $message->refresh();
    }

    public function sendMessage(School $school, CommunicationMessage $message): CommunicationMessage
    {
        $this->assertSchool($school, $message);
        abort_unless(in_array($message->status, [CommunicationMessage::STATUS_DRAFT, CommunicationMessage::STATUS_SCHEDULED], true), 422, 'This message has already been sent or cancelled.');
        abort_if($message->deliveries()->exists(), 422, 'Deliveries already exist for this message.');

        $recipients = $this->recipientsFor($school, $message->audience);
        abort_unless($recipients->isNotEmpty(), 422, 'No recipients resolved for this audience.');

        $now = now();
        $messageId = $message->getKey();
        $schoolId = $school->getKey();
        $channel = $message->channel;
        $deliveries = [];
        foreach ($recipients as $recipient) {
            $failedReason = null;
            if ($channel === 'email') {
                if ($recipient['type'] === 'user' && blank($recipient['email'] ?? null)) {
                    $failedReason = 'Recipient email is missing.';
                } elseif ($recipient['type'] === 'student') {
                    $failedReason = 'Student email is not available.';
                }
            }

            $deliveries[] = [
                'school_id' => $schoolId,
                'communication_message_id' => $messageId,
                'recipient_user_id' => $recipient['type'] === 'user' ? $recipient['id'] : null,
                'recipient_student_id' => $recipient['type'] === 'student' ? $recipient['id'] : null,
                'recipient_label' => $recipient['label'],
                'recipient_type' => $recipient['type'],
                'channel' => $channel,
                'status' => $failedReason === null ? MessageDelivery::STATUS_SENT : MessageDelivery::STATUS_FAILED,
                'sent_at' => $failedReason === null ? $now : null,
                'failure_reason' => $failedReason,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::transaction(function () use ($deliveries, $message, $now, $recipients): void {
            MessageDelivery::query()->insert($deliveries);

            $message->update([
                'status' => CommunicationMessage::STATUS_SENT,
                'sent_at' => $now,
                'recipient_count' => $recipients->count(),
            ]);
        });

        foreach ($recipients->where('type', 'user') as $recipient) {
            /** @var User|null $user */
            $user = $recipient['user'] ?? null;
            if (! $user) {
                continue;
            }

            $this->notifications->send($user, 'communication', [
                'title' => $message->subject,
                'subject' => $message->subject,
                'message' => $message->body,
                'template_key' => $message->message_template_id ? 'message_template:'.$message->message_template_id : null,
                'action_url' => route('account.notifications', [], false),
                'action_label' => 'Open notification center',
                'data' => ['communication_message_id' => $message->getKey()],
            ], [$channel], $school);
        }

        $this->audit->record($school, 'communication.message.sent', CommunicationMessage::class, $message->getKey(), [
            'recipient_count' => $recipients->count(),
            'channel' => $message->channel,
        ]);

        return $message->refresh();
    }

    public function dispatchDueMessages(School $school): int
    {
        $due = CommunicationMessage::query()->where('school_id', $school->getKey())
            ->where('status', CommunicationMessage::STATUS_SCHEDULED)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get();

        $dispatched = 0;
        foreach ($due as $message) {
            try {
                $this->sendMessage($school, $message);
                $dispatched++;
            } catch (\Throwable) {
                // Leave failed dispatches scheduled for review.
                continue;
            }
        }

        return $dispatched;
    }

    public function markDeliveryRead(School $school, MessageDelivery $delivery): MessageDelivery
    {
        $this->assertSchool($school, $delivery);
        abort_unless($delivery->status === MessageDelivery::STATUS_SENT, 422, 'Only a sent delivery can be marked read.');

        $delivery->update([
            'status' => MessageDelivery::STATUS_READ,
            'read_at' => now(),
        ]);
        $this->audit->record($school, 'communication.delivery.read', MessageDelivery::class, $delivery->getKey());

        return $delivery->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardStats(School $school): array
    {
        return [
            'announcements_published' => Announcement::query()->where('school_id', $school->getKey())->where('status', Announcement::STATUS_PUBLISHED)->count(),
            'announcements_draft' => Announcement::query()->where('school_id', $school->getKey())->where('status', Announcement::STATUS_DRAFT)->count(),
            'templates_active' => MessageTemplate::query()->where('school_id', $school->getKey())->where('is_active', true)->count(),
            'messages_sent' => CommunicationMessage::query()->where('school_id', $school->getKey())->where('status', CommunicationMessage::STATUS_SENT)->count(),
            'messages_scheduled' => CommunicationMessage::query()->where('school_id', $school->getKey())->where('status', CommunicationMessage::STATUS_SCHEDULED)->count(),
            'deliveries_sent' => MessageDelivery::query()->where('school_id', $school->getKey())->whereIn('status', [MessageDelivery::STATUS_SENT, MessageDelivery::STATUS_READ])->count(),
            'deliveries_read' => MessageDelivery::query()->where('school_id', $school->getKey())->where('status', MessageDelivery::STATUS_READ)->count(),
            'deliveries_failed' => MessageDelivery::query()->where('school_id', $school->getKey())->where('status', MessageDelivery::STATUS_FAILED)->count(),
        ];
    }

    /**
     * @return Collection<int, array{id: int, type: string, label: string, email: ?string, user?: User}>
     */
    private function recipientsFor(School $school, string $audience): Collection
    {
        $users = collect();
        $students = collect();

        if (in_array($audience, ['all', 'staff'], true)) {
            $users = $users->concat(User::query()->where('school_id', $school->getKey())->whereIn('role', self::STAFF_ROLES)->where('is_active', true)->orderBy('name')->get()
                ->map(fn (User $user): array => ['id' => $user->getKey(), 'type' => 'user', 'label' => $user->name, 'email' => $user->email, 'user' => $user]));
        }
        if (in_array($audience, ['all', 'parents'], true)) {
            $users = $users->concat(User::query()->where('school_id', $school->getKey())->where('role', 'parent')->where('is_active', true)->orderBy('name')->get()
                ->map(fn (User $user): array => ['id' => $user->getKey(), 'type' => 'user', 'label' => $user->name, 'email' => $user->email, 'user' => $user]));
        }
        if ($audience === 'teachers') {
            $users = User::query()->where('school_id', $school->getKey())->where('role', 'teacher')->where('is_active', true)->orderBy('name')->get()
                ->map(fn (User $user): array => ['id' => $user->getKey(), 'type' => 'user', 'label' => $user->name, 'email' => $user->email, 'user' => $user]);
        }
        if (in_array($audience, ['all', 'students'], true)) {
            $students = Student::query()->where('school_id', $school->getKey())->where('status', 'active')->orderBy('first_name')->get()
                ->map(fn (Student $student): array => ['id' => $student->getKey(), 'type' => 'student', 'label' => $student->full_name, 'email' => null]);
        }

        return $users->concat($students)->values();
    }

    private function assertSchool(School $school, object $model): void
    {
        abort_unless((int) $model->school_id === (int) $school->getKey(), 404);
    }
}
