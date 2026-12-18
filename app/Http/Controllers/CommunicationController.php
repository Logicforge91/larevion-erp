<?php

namespace App\Http\Controllers;

use App\Http\Requests\SchoolAdmin\ScheduleMessageRequest;
use App\Http\Requests\SchoolAdmin\StoreAnnouncementRequest;
use App\Http\Requests\SchoolAdmin\StoreMessageRequest;
use App\Http\Requests\SchoolAdmin\StoreTemplateRequest;
use App\Http\Requests\SchoolAdmin\UpdateAnnouncementRequest;
use App\Http\Requests\SchoolAdmin\UpdateTemplateRequest;
use App\Models\Announcement;
use App\Models\CommunicationMessage;
use App\Models\MessageDelivery;
use App\Models\MessageTemplate;
use App\Models\School;
use App\Services\CommunicationService;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommunicationController extends Controller
{
    public function __construct(
        private readonly CommunicationService $communication,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function storeAnnouncement(StoreAnnouncementRequest $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validated();
        $this->communication->createAnnouncement($school, $data, $request->user());

        return back()->with('status', 'Announcement created.');
    }

    public function updateAnnouncement(UpdateAnnouncementRequest $request, int $announcement): RedirectResponse
    {
        $school = $this->school();
        $model = Announcement::query()->where('school_id', $school->getKey())->whereKey($announcement)->firstOrFail();
        $data = $request->validated();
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

    public function storeTemplate(StoreTemplateRequest $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validated();
        $this->communication->createTemplate($school, $data, $request->user());

        return back()->with('status', 'Template created.');
    }

    public function updateTemplate(UpdateTemplateRequest $request, int $template): RedirectResponse
    {
        $school = $this->school();
        $model = MessageTemplate::query()->where('school_id', $school->getKey())->whereKey($template)->firstOrFail();
        $data = $request->validated();
        $this->communication->updateTemplate($school, $model, $data);

        return back()->with('status', 'Template updated.');
    }

    public function storeMessage(StoreMessageRequest $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validated();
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

    public function scheduleMessage(ScheduleMessageRequest $request, int $message): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validated();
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

    private function school(): School
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before using communication management.');

        return $school;
    }
}
