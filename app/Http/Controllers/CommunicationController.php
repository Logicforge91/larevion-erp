<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\CommunicationMessage;
use App\Models\MessageDelivery;
use App\Models\MessageTemplate;
use App\Models\School;
use App\Services\CommunicationService;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommunicationController extends Controller
{
    public function __construct(
        private readonly CommunicationService $communication,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->announcementRules());
        $this->communication->createAnnouncement($school, $data, $request->user());

        return back()->with('status', 'Announcement created.');
    }

    public function updateAnnouncement(Request $request, int $announcement): RedirectResponse
    {
        $school = $this->school();
        $model = Announcement::query()->where('school_id', $school->getKey())->whereKey($announcement)->firstOrFail();
        $data = $request->validate($this->announcementRules(updating: true));
        $this->communication->updateAnnouncement($school, $model, $data);

        return back()->with('status', 'Announcement updated.');
    }

    public function publishAnnouncement(Request $request, int $announcement): RedirectResponse
    {
        $school = $this->school();
        $model = Announcement::query()->where('school_id', $school->getKey())->whereKey($announcement)->firstOrFail();
        $this->communication->publishAnnouncement($school, $model);

        return back()->with('status', 'Announcement published.');
    }

    public function archiveAnnouncement(Request $request, int $announcement): RedirectResponse
    {
        $school = $this->school();
        $model = Announcement::query()->where('school_id', $school->getKey())->whereKey($announcement)->firstOrFail();
        $this->communication->archiveAnnouncement($school, $model);

        return back()->with('status', 'Announcement archived.');
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->templateRules($school));
        $this->communication->createTemplate($school, $data, $request->user());

        return back()->with('status', 'Template created.');
    }

    public function updateTemplate(Request $request, int $template): RedirectResponse
    {
        $school = $this->school();
        $model = MessageTemplate::query()->where('school_id', $school->getKey())->whereKey($template)->firstOrFail();
        $data = $request->validate($this->templateRules($school, updating: true, templateId: $template));
        $this->communication->updateTemplate($school, $model, $data);

        return back()->with('status', 'Template updated.');
    }

    public function storeMessage(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->messageRules($school) + [
            'intent' => ['sometimes', Rule::in(['draft', 'send', 'schedule'])],
            'scheduled_at' => ['nullable', 'date'],
        ]);
        $message = $this->communication->createMessage($school, $data, $request->user());
        $intent = $data['intent'] ?? 'draft';

        if ($intent === 'send') {
            $this->communication->sendMessage($school, $message);

            return back()->with('status', 'Message sent.');
        }

        if ($intent === 'schedule') {
            abort_unless(! empty($data['scheduled_at']), 422, 'A scheduled time is required.');
            $this->communication->scheduleMessage($school, $message, $data['scheduled_at']);

            return back()->with('status', 'Message scheduled.');
        }

        return back()->with('status', 'Message saved as draft.');
    }

    public function sendMessage(Request $request, int $message): RedirectResponse
    {
        $school = $this->school();
        $model = CommunicationMessage::query()->where('school_id', $school->getKey())->whereKey($message)->firstOrFail();
        $this->communication->sendMessage($school, $model);

        return back()->with('status', 'Message sent.');
    }

    public function scheduleMessage(Request $request, int $message): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['scheduled_at' => ['required', 'date']]);
        $model = CommunicationMessage::query()->where('school_id', $school->getKey())->whereKey($message)->firstOrFail();
        $this->communication->scheduleMessage($school, $model, $data['scheduled_at']);

        return back()->with('status', 'Message scheduled.');
    }

    public function cancelMessage(Request $request, int $message): RedirectResponse
    {
        $school = $this->school();
        $model = CommunicationMessage::query()->where('school_id', $school->getKey())->whereKey($message)->firstOrFail();
        $this->communication->cancelMessage($school, $model);

        return back()->with('status', 'Message cancelled.');
    }

    public function dispatchDue(Request $request): RedirectResponse
    {
        $school = $this->school();
        $count = $this->communication->dispatchDueMessages($school);

        return back()->with('status', $count.' scheduled message(s) dispatched.');
    }

    public function markDeliveryRead(Request $request, int $delivery): RedirectResponse
    {
        $school = $this->school();
        $model = MessageDelivery::query()->where('school_id', $school->getKey())->whereKey($delivery)->firstOrFail();
        $this->communication->markDeliveryRead($school, $model);

        return back()->with('status', 'Marked as read.');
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

    private function school(): School
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before using communication management.');

        return $school;
    }
}
