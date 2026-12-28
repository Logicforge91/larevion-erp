<?php

namespace App\Services\Operations;

use App\Models\AcademicHoliday;
use App\Models\AdmissionEnquiry;
use App\Models\Announcement;
use App\Models\AttendanceRecord;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookLoan;
use App\Models\BookReservation;
use App\Models\Certificate;
use App\Models\CommunicationMessage;
use App\Models\CorrespondenceRecord;
use App\Models\Department;
use App\Models\Designation;
use App\Models\DocumentTemplate;
use App\Models\EmergencyContact;
use App\Models\EmployeeOffboarding;
use App\Models\EmployeeOnboarding;
use App\Models\EventParticipant;
use App\Models\FeeInvoice;
use App\Models\FrontOfficeAppointment;
use App\Models\FrontOfficeComplaint;
use App\Models\GoodsReceipt;
use App\Models\HealthIncident;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelAttendance;
use App\Models\HostelComplaint;
use App\Models\HostelRoom;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryWarehouse;
use App\Models\JobOpening;
use App\Models\LeaveApplication;
use App\Models\MessageDelivery;
use App\Models\MessageTemplate;
use App\Models\MessMenu;
use App\Models\NotificationDeliveryLog;
use App\Models\OnboardingTask;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\PickupChangeRequest;
use App\Models\PurchaseOrder;
use App\Models\RouteStop;
use App\Models\SalaryStructure;
use App\Models\School;
use App\Models\SchoolAsset;
use App\Models\SchoolEvent;
use App\Models\Scopes\TenantScope;
use App\Models\StockMovement;
use App\Models\Student;
use App\Models\StudentMedicalRecord;
use App\Models\StudentTransportAllocation;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketReply;
use App\Models\TransportDriver;
use App\Models\TransportRoute;
use App\Models\User;
use App\Models\UserRole;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Models\VisitorPass;
use App\Models\WorkspaceRecord;
use App\Services\LibraryService;
use App\Services\PermissionService;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ScreenRowsService
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly LibraryService $library,
    ) {}

    /** @var list<string> */
    private const STAFF_USER_ROLES = ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin'];

    /** @return list<int>|null [total, active, pending, completed] for paginated screens */
    public function paginatedTotals(string $module, string $screen, $school): ?array
    {
        if (! $school->exists) {
            return null;
        }

        if ($module === 'settings' && $screen === 'users') {
            $query = $school->users()->whereIn('role', self::STAFF_USER_ROLES);

            return $this->booleanTotals($query, 'is_active');
        }

        if ($module === 'hr' && $screen === 'employee-list') {
            $query = User::query()->where('school_id', $school->getKey())->whereIn('role', self::STAFF_USER_ROLES);

            return $this->booleanTotals($query, 'is_active');
        }

        if ($module === 'library' && in_array($screen, ['catalogue', 'add-book'], true)) {
            $query = Book::query()->where('school_id', $school->getKey());

            return $this->booleanTotals($query, 'is_active');
        }

        if ($module === 'reports' && $screen === 'student-reports') {
            $query = Student::query()->where('school_id', $school->getKey());

            return $this->statusTotals($query, 'status', ['active']);
        }

        if ($module === 'reports' && $screen === 'attendance-reports') {
            $query = AttendanceRecord::query()->where('school_id', $school->getKey());

            return $this->statusTotals($query, 'workflow_status', ['approved', 'recorded'], ['pending', 'submitted', 'open'], ['completed', 'paid', 'closed']);
        }

        if ($module === 'reports' && $screen === 'financial-reports') {
            $query = FeeInvoice::query()->where('school_id', $school->getKey());

            return $this->statusTotals($query, 'status', ['active', 'approved', 'recorded'], ['pending', 'submitted', 'open'], ['completed', 'paid', 'closed']);
        }

        return null;
    }

    /** @return list<int> [total, active, pending, completed] */
    private function booleanTotals(Builder|Relation $query, string $column): array
    {
        $totals = $query
            ->selectRaw("COUNT(*) AS total, SUM(CASE WHEN {$column} = 1 THEN 1 ELSE 0 END) AS active")
            ->first();

        return [(int) ($totals?->total ?? 0), (int) ($totals?->active ?? 0), 0, 0];
    }

    /** @param array<string> ...$groups */
    private function statusTotals(Builder|Relation $query, string $column, array ...$groups): array
    {
        $expressions = ['COUNT(*) AS total'];
        foreach ($groups as $index => $statuses) {
            $quotedStatuses = collect($statuses)->map(fn (string $status): string => "'".str_replace("'", "''", $status)."'")->implode(', ');
            $expressions[] = "SUM(CASE WHEN {$column} IN ({$quotedStatuses}) THEN 1 ELSE 0 END) AS status_{$index}";
        }
        $totals = $query->selectRaw(implode(', ', $expressions))->first();

        return [
            (int) ($totals?->total ?? 0),
            (int) ($totals?->status_0 ?? 0),
            (int) ($totals?->status_1 ?? 0),
            (int) ($totals?->status_2 ?? 0),
        ];
    }

    public function rows(string $module, string $screen, $school): array|Paginator
    {
        if (! $school->exists) {
            return [];
        }

        $canManageUsers = auth()->user() instanceof User
            && $this->permissions->allowsForAction(auth()->user(), 'App\\Http\\Controllers\\OperationsController::rows / settings update');

        try {
            return match (true) {
                $module === 'front-office' && $screen === 'enquiries' => $school->admissionEnquiries()->latest()->limit(100)->get()->map(fn (AdmissionEnquiry $enquiry): array => [
                    'id' => $enquiry->id,
                    'name' => $enquiry->name,
                    'detail' => $enquiry->contact ?: 'No contact recorded',
                    'owner' => $enquiry->class_name ?: '—',
                    'updated' => optional($enquiry->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $enquiry->status)),
                ])->all(),
                $module === 'front-office' && $screen === 'visitors' => VisitorPass::query()->where('school_id', $school->getKey())->with(['host', 'student'])->latest('expected_at')->latest('id')->limit(100)->get()->map(fn (VisitorPass $pass): array => [
                    'id' => $pass->id,
                    'name' => $pass->visitor_name,
                    'detail' => $pass->pass_number.($pass->purpose ? ' · '.$pass->purpose : ''),
                    'owner' => $pass->host?->name ?: ($pass->student?->full_name ?? '—'),
                    'updated' => optional($pass->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $pass->status)),
                ])->all(),
                $module === 'front-office' && $screen === 'appointments' => FrontOfficeAppointment::query()->where('school_id', $school->getKey())->with(['host', 'student'])->orderBy('scheduled_at')->limit(100)->get()->map(fn (FrontOfficeAppointment $appointment): array => [
                    'id' => $appointment->id,
                    'name' => $appointment->title,
                    'detail' => $appointment->requester_name.($appointment->scheduled_at ? ' · '.$appointment->scheduled_at->format('d M Y H:i') : ''),
                    'owner' => $appointment->host?->name ?: '—',
                    'updated' => optional($appointment->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $appointment->status)),
                ])->all(),
                $module === 'front-office' && $screen === 'complaints' => FrontOfficeComplaint::query()->where('school_id', $school->getKey())->with(['assignee', 'student'])->latest()->limit(100)->get()->map(fn (FrontOfficeComplaint $complaint): array => [
                    'id' => $complaint->id,
                    'name' => $complaint->subject,
                    'detail' => $complaint->complaint_number.' · '.$complaint->complainant_name,
                    'owner' => $complaint->assignee?->name ?: 'Unassigned',
                    'updated' => optional($complaint->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $complaint->status)),
                ])->all(),
                $module === 'front-office' && $screen === 'correspondence' => CorrespondenceRecord::query()->where('school_id', $school->getKey())->with('filer')->latest('correspondent_date')->latest('id')->limit(100)->get()->map(fn (CorrespondenceRecord $record): array => [
                    'id' => $record->id,
                    'name' => $record->subject,
                    'detail' => $record->reference_number.' · '.ucfirst($record->direction).' · '.ucfirst($record->channel),
                    'owner' => $record->correspondent_name,
                    'updated' => $record->correspondent_date?->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $record->status)),
                ])->all(),
                $module === 'front-office' && $screen === 'pickup-authorization' => PickupChangeRequest::query()->where('school_id', $school->getKey())->with('student')->latest('requested_date')->latest('id')->limit(100)->get()->map(fn (PickupChangeRequest $request): array => [
                    'id' => $request->id,
                    'name' => $request->authorized_person_name,
                    'detail' => ($request->student?->full_name ?? 'Student').($request->requested_date ? ' · '.$request->requested_date->format('d M Y') : ''),
                    'owner' => $request->requested_by_name,
                    'updated' => optional($request->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($request->status),
                ])->all(),
                $module === 'communication' && $screen === 'announcements' => Announcement::query()->where('school_id', $school->getKey())->with('creator')->latest('published_at')->latest()->limit(100)->get()->map(fn (Announcement $announcement): array => [
                    'id' => $announcement->id,
                    'name' => $announcement->title,
                    'detail' => ucfirst($announcement->audience),
                    'owner' => $announcement->creator?->name ?: '—',
                    'updated' => $announcement->published_at?->format('d M Y') ?: optional($announcement->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($announcement->status),
                ])->all(),
                $module === 'communication' && $screen === 'inbox' => MessageDelivery::query()->where('school_id', $school->getKey())->where('recipient_user_id', auth()->id())->with('message')->latest()->limit(100)->get()->map(fn (MessageDelivery $delivery): array => [
                    'id' => $delivery->id,
                    'name' => $delivery->message?->subject ?? 'Message',
                    'detail' => ucfirst(str_replace('_', ' ', $delivery->channel)),
                    'owner' => $delivery->message?->sender?->name ?: '—',
                    'updated' => $delivery->sent_at?->format('d M Y') ?: '—',
                    'status' => ucfirst($delivery->status),
                ])->all(),
                $module === 'communication' && $screen === 'compose' => CommunicationMessage::query()->where('school_id', $school->getKey())->with(['template', 'sender'])->latest()->limit(100)->get()->map(fn (CommunicationMessage $message): array => [
                    'id' => $message->id,
                    'name' => $message->subject,
                    'detail' => ucfirst(str_replace('_', ' ', $message->channel)).' · '.ucfirst($message->audience),
                    'owner' => $message->recipient_count.' recipients',
                    'updated' => $message->sent_at?->format('d M Y') ?: optional($message->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($message->status),
                ])->all(),
                $module === 'communication' && $screen === 'templates' => MessageTemplate::query()->where('school_id', $school->getKey())->orderBy('name')->limit(100)->get()->map(fn (MessageTemplate $template): array => [
                    'id' => $template->id,
                    'name' => $template->name,
                    'detail' => ucfirst(str_replace('_', ' ', $template->channel)),
                    'owner' => $template->subject ?: '—',
                    'updated' => optional($template->updated_at)->format('d M Y') ?: '—',
                    'status' => $template->is_active ? 'Active' : 'Inactive',
                ])->all(),
                $module === 'communication' && $screen === 'scheduled-messages' => CommunicationMessage::query()->where('school_id', $school->getKey())->where('status', CommunicationMessage::STATUS_SCHEDULED)->orderBy('scheduled_at')->limit(100)->get()->map(fn (CommunicationMessage $message): array => [
                    'id' => $message->id,
                    'name' => $message->subject,
                    'detail' => ucfirst(str_replace('_', ' ', $message->channel)).' · '.ucfirst($message->audience),
                    'owner' => $message->scheduled_at?->format('d M Y H:i') ?: '—',
                    'updated' => optional($message->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($message->status),
                ])->all(),
                $module === 'communication' && $screen === 'delivery-history' => $this->communicationDeliveryHistory($school),
                $module === 'events' && $screen === 'calendar' => $this->calendarRows($school),
                $module === 'events' && $screen === 'create-event' => SchoolEvent::query()->where('school_id', $school->getKey())->withCount('participants')->orderBy('event_date')->limit(100)->get()->map(fn (SchoolEvent $event): array => [
                    'id' => $event->id,
                    'name' => $event->title,
                    'detail' => ucfirst($event->category).' · '.($event->event_date?->format('d M Y') ?: '—'),
                    'owner' => $event->participants_count.' participants',
                    'updated' => optional($event->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($event->status),
                ])->all(),
                $module === 'events' && $screen === 'participants' => EventParticipant::query()->where('school_id', $school->getKey())->with(['event', 'student', 'user'])->latest()->limit(100)->get()->map(fn (EventParticipant $participant): array => [
                    'id' => $participant->id,
                    'name' => $participant->label(),
                    'detail' => ($participant->event?->title ?? 'Event').' · '.ucfirst($participant->role),
                    'owner' => ucfirst($participant->participant_type),
                    'updated' => optional($participant->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($participant->status),
                ])->all(),
                $module === 'events' && $screen === 'attendance' => EventParticipant::query()->where('school_id', $school->getKey())->whereIn('status', [EventParticipant::STATUS_ATTENDED, EventParticipant::STATUS_ABSENT, EventParticipant::STATUS_CONFIRMED])->with(['event', 'student', 'user'])->latest()->limit(100)->get()->map(fn (EventParticipant $participant): array => [
                    'id' => $participant->id,
                    'name' => $participant->label(),
                    'detail' => $participant->event?->title ?? 'Event',
                    'owner' => ucfirst($participant->participant_type),
                    'updated' => optional($participant->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($participant->status),
                ])->all(),
                $module === 'certificates' && $screen === 'templates' => DocumentTemplate::query()->where('school_id', $school->getKey())->latest()->limit(100)->get()->map(fn (DocumentTemplate $template): array => [
                    'id' => $template->id,
                    'name' => $template->name,
                    'detail' => $template->code.' · v'.$template->version,
                    'owner' => ucfirst(str_replace('-', ' ', $template->type)),
                    'updated' => optional($template->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($template->status),
                ])->all(),
                $module === 'certificates' && $screen === 'student-selection' => Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(100)->get()->map(fn (Student $student): array => [
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'detail' => $student->admission_number,
                    'owner' => trim(($student->class_name ?? '').' '.($student->section ?? '')),
                    'updated' => optional($student->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($student->status),
                ])->all(),
                $module === 'certificates' && $screen === 'preview' => Certificate::query()->where('school_id', $school->getKey())->with(['student', 'template'])->latest()->limit(100)->get()->map(fn (Certificate $certificate): array => [
                    'id' => $certificate->id,
                    'name' => $certificate->certificate_number,
                    'detail' => ($certificate->student?->full_name ?? 'Student').' · '.ucfirst(str_replace('_', ' ', $certificate->certificate_type)),
                    'owner' => $certificate->template?->name ?: 'Standard',
                    'updated' => optional($certificate->generated_at ?? $certificate->created_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($certificate->status),
                ])->all(),
                $module === 'certificates' && $screen === 'generation' => Certificate::query()->where('school_id', $school->getKey())->with(['student', 'generator'])->latest()->limit(100)->get()->map(fn (Certificate $certificate): array => [
                    'id' => $certificate->id,
                    'name' => $certificate->certificate_number,
                    'detail' => ($certificate->student?->full_name ?? 'Student').' · '.($certificate->certificate_type),
                    'owner' => $certificate->generator?->name ?: '—',
                    'updated' => optional($certificate->issued_on)->format('d M Y') ?: '—',
                    'status' => ucfirst($certificate->status),
                ])->all(),
                $module === 'id-cards' && $screen === 'templates' => DocumentTemplate::query()->where('school_id', $school->getKey())->where('type', 'id-card')->latest()->limit(100)->get()->map(fn (DocumentTemplate $template): array => [
                    'id' => $template->id,
                    'name' => $template->name,
                    'detail' => $template->code.' · v'.$template->version,
                    'owner' => 'ID card',
                    'updated' => optional($template->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($template->status),
                ])->all(),
                $module === 'id-cards' && $screen === 'bulk-generation' => Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(100)->get()->map(fn (Student $student): array => [
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'detail' => $student->admission_number,
                    'owner' => trim(($student->class_name ?? '').' '.($student->section ?? '')),
                    'updated' => optional($student->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($student->status),
                ])->all(),
                $module === 'id-cards' && $screen === 'printing' => Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(100)->get()->map(fn (Student $student): array => [
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'detail' => $student->admission_number.' · '.trim(($student->class_name ?? '').' '.($student->section ?? '')),
                    'owner' => 'ID card',
                    'updated' => optional($student->updated_at)->format('d M Y') ?: '—',
                    'status' => 'Ready',
                ])->all(),
                $module === 'help-desk' && $screen === 'tickets' => SupportTicket::query()->where('school_id', $school->getKey())->with(['requester', 'assignee'])->withCount(['replies', 'attachments'])->latest()->limit(100)->get()->map(fn (SupportTicket $ticket): array => [
                    'id' => $ticket->id,
                    'name' => $ticket->ticket_number ?: 'Ticket #'.$ticket->id,
                    'detail' => $ticket->subject.' · '.ucfirst(str_replace('_', ' ', $ticket->priority)),
                    'owner' => $ticket->assignee?->name ?: 'Unassigned',
                    'updated' => optional($ticket->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $ticket->status)),
                ])->all(),
                $module === 'help-desk' && $screen === 'create-ticket' => SupportTicket::query()->where('school_id', $school->getKey())->with(['requester', 'assignee'])->latest()->limit(100)->get()->map(fn (SupportTicket $ticket): array => [
                    'id' => $ticket->id,
                    'name' => $ticket->subject,
                    'detail' => ($ticket->ticket_number ?: 'Ticket #'.$ticket->id).' · '.($ticket->requester?->name ?? '—'),
                    'owner' => ucfirst(str_replace('_', ' ', $ticket->category)),
                    'updated' => optional($ticket->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $ticket->status)),
                ])->all(),
                $module === 'help-desk' && $screen === 'replies' => SupportTicketReply::query()->whereHas('ticket', fn ($query) => $query->where('school_id', $school->getKey()))->with(['ticket', 'author'])->latest()->limit(100)->get()->map(fn (SupportTicketReply $reply): array => [
                    'id' => $reply->id,
                    'name' => $reply->ticket?->ticket_number ?: 'Ticket',
                    'detail' => ($reply->body ?: 'Reply').' · '.($reply->author?->name ?? '—'),
                    'owner' => $reply->is_internal ? 'Internal note' : 'Reply',
                    'updated' => optional($reply->created_at)->format('d M Y H:i') ?: '—',
                    'status' => $reply->is_internal ? 'Internal' : 'Visible',
                ])->all(),
                $module === 'help-desk' && $screen === 'attachments' => SupportTicketAttachment::query()->whereHas('ticket', fn ($query) => $query->where('school_id', $school->getKey()))->with(['ticket', 'uploader'])->latest()->limit(100)->get()->map(fn (SupportTicketAttachment $attachment): array => [
                    'id' => $attachment->id,
                    'name' => $attachment->file_name,
                    'detail' => ($attachment->ticket?->ticket_number ?: 'Ticket').' · '.($attachment->uploader?->name ?? '—'),
                    'owner' => $attachment->mime_type ?: '—',
                    'updated' => optional($attachment->created_at)->format('d M Y') ?: '—',
                    'status' => 'Attached',
                ])->all(),
                $module === 'help-desk' && $screen === 'resolution' => SupportTicket::query()->where('school_id', $school->getKey())->with(['requester', 'assignee'])->latest('resolved_at')->limit(100)->get()->map(fn (SupportTicket $ticket): array => [
                    'id' => $ticket->id,
                    'name' => $ticket->ticket_number ?: 'Ticket #'.$ticket->id,
                    'detail' => $ticket->subject.($ticket->resolution_notes ? ' · '.$ticket->resolution_notes : ''),
                    'owner' => $ticket->assignee?->name ?: 'Unassigned',
                    'updated' => optional($ticket->resolved_at ?? $ticket->closed_at ?? $ticket->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $ticket->status)),
                ])->all(),
                $module === 'health' && $screen === 'student-profile' => StudentMedicalRecord::query()->where('school_id', $school->getKey())->with(['student', 'recorder'])->latest()->limit(100)->get()->map(fn (StudentMedicalRecord $record): array => [
                    'id' => $record->id,
                    'name' => $record->student?->full_name ?? 'Student',
                    'detail' => implode(' · ', array_filter([
                        $record->conditions ? 'Conditions: '.$record->conditions : null,
                        $record->allergies ? 'Allergies: '.$record->allergies : null,
                        'Recorded '.($record->created_at?->format('d M Y') ?: '—').($record->recorder ? ' by '.$record->recorder->name : ''),
                    ])),
                    'owner' => $record->student?->class_name ?? '—',
                    'updated' => optional($record->updated_at)->format('d M Y') ?: '—',
                    'status' => 'On file',
                ])->all(),
                $module === 'health' && $screen === 'emergency-contacts' => EmergencyContact::query()->where('school_id', $school->getKey())->with(['student'])->orderByDesc('is_primary')->latest()->limit(100)->get()->map(fn (EmergencyContact $contact): array => [
                    'id' => $contact->id,
                    'name' => $contact->name,
                    'detail' => ($contact->student?->full_name ?? 'Student').' · '.$contact->phone,
                    'owner' => $contact->relationship ?: '—',
                    'updated' => optional($contact->updated_at)->format('d M Y') ?: '—',
                    'status' => $contact->is_primary ? 'Primary' : 'Contact',
                ])->all(),
                $module === 'health' && $screen === 'incidents' => HealthIncident::query()->where('school_id', $school->getKey())->with(['student', 'user'])->latest('incident_at')->limit(100)->get()->map(fn (HealthIncident $incident): array => [
                    'id' => $incident->id,
                    'name' => $incident->student?->full_name ?? $incident->user?->name ?? 'Subject',
                    'detail' => ($incident->description ?: 'Incident').' · '.ucfirst($incident->severity).' · '.($incident->incident_at?->format('d M Y H:i') ?: '—').($incident->location ? ' · '.$incident->location : ''),
                    'owner' => $incident->subject_type === 'user' ? 'Staff' : 'Student',
                    'updated' => optional($incident->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($incident->status),
                ])->all(),
                $module === 'hr' && $screen === 'employee-list' => User::query()->where('school_id', $school->getKey())->whereIn('role', self::STAFF_USER_ROLES)->with(['department:id,name', 'designation:id,name'])->latest()->paginate(25)->through(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'detail' => $user->email,
                    'owner' => ucfirst(str_replace('_', ' ', $user->role)).($user->department ? ' · '.$user->department->name : ''),
                    'updated' => optional($user->updated_at)->format('d M Y') ?: '—',
                    'status' => $user->is_active ? 'Active' : 'Disabled',
                    'can_disable' => $canManageUsers
                        && ! auth()->user()->is($user)
                        && ($user->role !== 'school_admin' || $this->permissions->hasPlatformAccess(auth()->user())),
                ]),
                $module === 'hr' && $screen === 'departments' => $school->departments()->withCount(['users' => fn ($query) => $query->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin'])])->orderBy('name')->limit(100)->get()->map(fn (Department $department): array => [
                    'id' => $department->id,
                    'name' => $department->name,
                    'detail' => $department->code,
                    'owner' => $department->users_count.' employees',
                    'updated' => optional($department->updated_at)->format('d M Y') ?: '—',
                    'status' => $department->is_active ? 'Active' : 'Inactive',
                    'description' => $department->description,
                ])->all(),
                $module === 'hr' && $screen === 'designations' => Designation::query()->where('school_id', $school->getKey())->with('department')->withCount('users')->orderBy('name')->limit(100)->get()->map(fn (Designation $designation): array => [
                    'id' => $designation->id,
                    'name' => $designation->name,
                    'detail' => $designation->code ?: ($designation->description ?: 'No code recorded'),
                    'owner' => ($designation->department?->name ?: 'School-wide').' · '.$designation->users_count.' employees',
                    'updated' => optional($designation->updated_at)->format('d M Y') ?: '—',
                    'status' => $designation->is_active ? 'Active' : 'Inactive',
                ])->all(),
                $module === 'hr' && $screen === 'onboarding' => EmployeeOnboarding::query()->where('school_id', $school->getKey())->with(['user', 'mentor'])->withCount([
                    'tasks',
                    'tasks as required_tasks_count' => fn ($query) => $query->where('is_required', true),
                    'tasks as completed_required_tasks_count' => fn ($query) => $query->where('is_required', true)->where('status', OnboardingTask::STATUS_COMPLETED),
                ])->latest('start_date')->limit(100)->get()->map(fn (EmployeeOnboarding $onboarding): array => [
                    'id' => $onboarding->id,
                    'name' => $onboarding->user?->name ?? 'Employee',
                    'detail' => 'Starts '.($onboarding->start_date?->format('d M Y') ?: '—').($onboarding->mentor ? ' · Mentor '.$onboarding->mentor->name : ''),
                    'owner' => $onboarding->tasks_count.' tasks · '.$onboarding->completed_required_tasks_count.'/'.$onboarding->required_tasks_count.' required done',
                    'updated' => optional($onboarding->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $onboarding->status)),
                ])->all(),
                $module === 'hr' && $screen === 'recruitment' => JobOpening::query()->where('school_id', $school->getKey())->with('department')->withCount('applications')->latest()->limit(100)->get()->map(fn (JobOpening $opening): array => [
                    'id' => $opening->id,
                    'name' => $opening->title,
                    'detail' => ucfirst(str_replace('_', ' ', $opening->employment_type)).($opening->department ? ' · '.$opening->department->name : ''),
                    'owner' => $opening->applications_count.' applications',
                    'updated' => optional($opening->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($opening->status),
                ])->all(),
                $module === 'hr' && $screen === 'offboarding' => EmployeeOffboarding::query()->where('school_id', $school->getKey())->with('user.department')->latest('last_working_day')->limit(100)->get()->map(fn (EmployeeOffboarding $offboarding): array => [
                    'id' => $offboarding->id,
                    'name' => $offboarding->user?->name ?? 'Employee',
                    'detail' => $offboarding->reason.' · Last day '.($offboarding->last_working_day?->format('d M Y') ?: '—'),
                    'owner' => $offboarding->user?->department?->name ?: ($offboarding->user?->department_id ? 'Department' : '—'),
                    'updated' => optional($offboarding->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($offboarding->status),
                ])->all(),
                $module === 'hr' && $screen === 'employee-profile' => User::query()->where('school_id', $school->getKey())->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin', 'school_owner'])->with(['department', 'designation'])->orderBy('name')->limit(100)->get()->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'detail' => $user->email,
                    'owner' => ucfirst(str_replace('_', ' ', $user->role)).($user->department ? ' · '.$user->department->name : '').($user->designation ? ' · '.$user->designation->name : ''),
                    'updated' => optional($user->updated_at)->format('d M Y') ?: '—',
                    'status' => $user->is_active ? 'Active' : 'Disabled',
                ])->all(),
                $module === 'hr' && $screen === 'leave' => LeaveApplication::query()->where('school_id', $school->getKey())->whereNotNull('employee_id')->with(['employee:id,name,email,department_id', 'employee.department:id,name'])->latest('starts_on')->limit(100)->get()->map(fn (LeaveApplication $leave): array => [
                    'id' => $leave->id,
                    'name' => $leave->employee?->name ?? 'Former employee',
                    'detail' => ucfirst(str_replace('_', ' ', $leave->leave_type)),
                    'owner' => $leave->employee?->department?->name ?: 'Current scope',
                    'updated' => $leave->starts_on?->format('d M Y') ?: '—',
                    'status' => ucfirst($leave->status),
                ])->all(),
                $module === 'settings' && $screen === 'users' => $this->settingsUsers($school, $canManageUsers),
                $module === 'settings' && $screen === 'branches' => $school->branches()->latest('name')->limit(100)->get()->map(fn ($branch): array => [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'detail' => $branch->code,
                    'owner' => $branch->address ?: 'No address recorded',
                    'updated' => optional($branch->updated_at)->format('d M Y') ?: '—',
                    'status' => $branch->is_active ? 'Active' : 'Inactive',
                    'phone' => $branch->phone,
                ])->all(),
                $module === 'settings' && $screen === 'audit-logs' => $school->auditLogs()->latest()->limit(100)->get()->map(fn ($log): array => [
                    'name' => $log->action,
                    'detail' => trim(($log->entity_type ?: 'Record').' '.($log->entity_id ?: '')),
                    'owner' => $log->user_id ? 'User #'.$log->user_id : 'System',
                    'updated' => optional($log->created_at)->format('d M Y H:i') ?: '—',
                    'status' => 'Recorded',
                ])->all(),
                $module === 'reports' && $screen === 'student-reports' => Student::query()->where('school_id', $school->getKey())->latest()->paginate(25)->through(fn (Student $student): array => [
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'detail' => $student->admission_number,
                    'owner' => trim(($student->class_name ?: '—').' · '.($student->section ?: '—')),
                    'updated' => optional($student->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($student->status ?: 'inactive'),
                ]),
                $module === 'reports' && $screen === 'attendance-reports' => AttendanceRecord::query()->where('school_id', $school->getKey())->with('student')->latest('attendance_date')->paginate(25)->through(fn (AttendanceRecord $record): array => [
                    'id' => $record->id,
                    'name' => $record->student?->full_name ?: 'Student #'.$record->student_id,
                    'detail' => optional($record->attendance_date)->format('d M Y').' · '.ucfirst($record->period),
                    'owner' => ucfirst($record->status),
                    'updated' => optional($record->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $record->workflow_status)),
                ]),
                $module === 'reports' && $screen === 'financial-reports' => FeeInvoice::query()->where('school_id', $school->getKey())->with('student')->latest()->paginate(25)->through(fn (FeeInvoice $invoice): array => [
                    'id' => $invoice->id,
                    'name' => $invoice->invoice_number,
                    'detail' => $invoice->student?->full_name ?: 'Student #'.$invoice->student_id,
                    'owner' => number_format((float) $invoice->total, 2),
                    'updated' => optional($invoice->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($invoice->status),
                ]),
                $module === 'library' && in_array($screen, ['catalogue', 'add-book'], true) => Book::query()->where('school_id', $school->getKey())->withCount(['copies', 'availableCopies'])->orderBy('title')->paginate(25)->through(fn (Book $book): array => [
                    'id' => $book->id,
                    'name' => $book->title,
                    'detail' => trim(($book->author ?: 'Unknown author').($book->isbn ? ' · ISBN '.$book->isbn : '')),
                    'owner' => $book->category ?: 'General',
                    'updated' => optional($book->updated_at)->format('d M Y') ?: '—',
                    'status' => $book->is_active ? 'Active' : 'Inactive',
                    'copies_count' => $book->copies_count,
                    'available_count' => $book->available_copies_count,
                ]),
                $module === 'library' && in_array($screen, ['book-copies', 'stock-verification'], true) => BookCopy::query()->where('school_id', $school->getKey())->with('book')->orderBy('accession_number')->limit(200)->get()->map(fn (BookCopy $copy): array => [
                    'id' => $copy->id,
                    'name' => $copy->accession_number,
                    'detail' => $copy->book?->title ?: 'Unknown book',
                    'owner' => ucfirst($copy->status).($copy->condition ? ' · '.$copy->condition : ''),
                    'updated' => optional($copy->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($copy->status),
                ])->all(),
                $module === 'library' && in_array($screen, ['issue', 'return'], true) => BookLoan::query()->where('school_id', $school->getKey())->whereIn('status', BookLoan::ACTIVE_STATUSES)->with(['copy.book'])->orderBy('due_at')->latest('issued_at')->limit(100)->get()->map(fn (BookLoan $loan): array => [
                    'id' => $loan->id,
                    'name' => $loan->borrower_name,
                    'detail' => trim(($loan->copy?->book?->title ?: 'Unknown book').' · '.($loan->copy?->accession_number ?: '')),
                    'owner' => 'Due '.($loan->due_at?->format('d M Y') ?: '—'),
                    'updated' => optional($loan->issued_at)->format('d M Y') ?: '—',
                    'status' => $loan->due_at && $loan->due_at->isPast() ? 'Overdue' : ucfirst($loan->status),
                ])->all(),
                $module === 'library' && $screen === 'reservation' => BookReservation::query()->where('school_id', $school->getKey())->with('book')->orderBy('reserved_at')->limit(100)->get()->map(fn (BookReservation $reservation): array => [
                    'id' => $reservation->id,
                    'name' => $reservation->borrower_name,
                    'detail' => $reservation->book?->title ?: 'Unknown book',
                    'owner' => 'Expires '.($reservation->expires_at?->format('d M Y') ?: '—'),
                    'updated' => optional($reservation->reserved_at)->format('d M Y') ?: '—',
                    'status' => $reservation->status === BookReservation::STATUS_WAITING && $reservation->expires_at && $reservation->expires_at->isPast()
                        ? 'Expired'
                        : ucfirst(str_replace('_', ' ', $reservation->status)),
                ])->all(),
                $module === 'library' && $screen === 'overdue' => BookLoan::query()->where('school_id', $school->getKey())->whereIn('status', BookLoan::ACTIVE_STATUSES)->where('due_at', '<', now())->with(['copy.book'])->orderBy('due_at')->limit(100)->get()->map(fn (BookLoan $loan): array => [
                    'id' => $loan->id,
                    'name' => $loan->borrower_name,
                    'detail' => trim(($loan->copy?->book?->title ?: 'Unknown book').' · '.($loan->copy?->accession_number ?: '')),
                    'owner' => 'Due '.($loan->due_at?->format('d M Y') ?: '—').' · Fine so far '.number_format($this->library->calculateFine($school, $loan), 2),
                    'updated' => optional($loan->issued_at)->format('d M Y') ?: '—',
                    'status' => 'Overdue',
                ])->all(),
                $module === 'transport' && $screen === 'vehicles' => Vehicle::query()->where('school_id', $school->getKey())->orderBy('registration_number')->limit(100)->get()->map(fn (Vehicle $vehicle): array => [
                    'id' => $vehicle->id,
                    'name' => $vehicle->registration_number,
                    'detail' => trim(ucfirst((string) $vehicle->type).($vehicle->make ? ' · '.$vehicle->make.' '.$vehicle->model : '').($vehicle->capacity ? ' · '.$vehicle->capacity.' seats' : '')),
                    'owner' => $vehicle->gps_device_id ? 'GPS '.$vehicle->gps_device_id : 'No GPS',
                    'updated' => optional($vehicle->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $vehicle->is_active ? $vehicle->status : 'Inactive')),
                ])->all(),
                $module === 'transport' && $screen === 'drivers' => TransportDriver::query()->where('school_id', $school->getKey())->orderBy('name')->limit(100)->get()->map(fn (TransportDriver $driver): array => [
                    'id' => $driver->id,
                    'name' => $driver->name,
                    'detail' => trim(($driver->phone ?: 'No phone').($driver->license_number ? ' · Licence '.$driver->license_number : '')),
                    'owner' => $driver->license_expiry ? 'Licence expires '.$driver->license_expiry->format('d M Y') : 'No licence expiry',
                    'updated' => optional($driver->updated_at)->format('d M Y') ?: '—',
                    'status' => $driver->licenseExpired() ? 'Licence expired' : ucfirst(str_replace('_', ' ', $driver->status)),
                ])->all(),
                $module === 'transport' && in_array($screen, ['route-builder', 'authorized-tracking'], true) => TransportRoute::query()->where('school_id', $school->getKey())->with(['vehicle', 'driver'])->withCount(['stops', 'activeAllocations'])->orderBy('name')->limit(100)->get()->map(fn (TransportRoute $route): array => [
                    'id' => $route->id,
                    'name' => $route->name.' ('.$route->code.')',
                    'detail' => trim(($route->vehicle?->registration_number ?: 'No vehicle').' · '.($route->driver?->name ?: 'No driver').' · '.$route->stops_count.' stops'),
                    'owner' => $route->active_allocations_count.' students allocated',
                    'updated' => optional($route->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($route->status),
                ])->all(),
                $module === 'transport' && $screen === 'stops' => RouteStop::query()->where('school_id', $school->getKey())->with('transportRoute')->orderBy('sequence')->limit(200)->get()->map(fn (RouteStop $stop): array => [
                    'id' => $stop->id,
                    'name' => $stop->name,
                    'detail' => ($stop->transportRoute?->name ?: 'Route').' · Stop '.$stop->sequence,
                    'owner' => trim(($stop->pickup_time ?: '').($stop->drop_time ? ' · Drop '.$stop->drop_time : '')) ?: '—',
                    'updated' => optional($stop->updated_at)->format('d M Y') ?: '—',
                    'status' => 'Active',
                ])->all(),
                $module === 'transport' && $screen === 'allocation' => StudentTransportAllocation::query()->where('school_id', $school->getKey())->with(['student', 'transportRoute', 'routeStop'])->latest()->limit(100)->get()->map(fn (StudentTransportAllocation $allocation): array => [
                    'id' => $allocation->id,
                    'name' => $allocation->student?->full_name ?: 'Student #'.$allocation->student_id,
                    'detail' => ($allocation->transportRoute?->name ?: 'Route').($allocation->routeStop ? ' · '.$allocation->routeStop->name : ''),
                    'owner' => 'From '.($allocation->starts_on?->format('d M Y') ?: '—'),
                    'updated' => optional($allocation->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($allocation->status),
                ])->all(),
                $module === 'transport' && $screen === 'maintenance' => VehicleMaintenance::query()->where('school_id', $school->getKey())->with('vehicle')->latest('serviced_on')->limit(100)->get()->map(fn (VehicleMaintenance $record): array => [
                    'id' => $record->id,
                    'name' => $record->title,
                    'detail' => ($record->vehicle?->registration_number ?: 'Vehicle').' · '.ucfirst($record->type).($record->vendor ? ' · '.$record->vendor : ''),
                    'owner' => number_format((float) $record->cost, 2).($record->next_due_on ? ' · Next '.$record->next_due_on->format('d M Y') : ''),
                    'updated' => optional($record->serviced_on)?->format('d M Y') ?: '—',
                    'status' => ucfirst($record->status),
                ])->all(),
                $module === 'payroll' && $screen === 'salary-structure' => SalaryStructure::query()->where('school_id', $school->getKey())->with('user')->orderByDesc('effective_from')->limit(100)->get()->map(fn (SalaryStructure $structure): array => [
                    'id' => $structure->id,
                    'name' => $structure->user?->name ?: 'Employee #'.$structure->user_id,
                    'detail' => ucfirst(str_replace('_', ' ', (string) $structure->user?->role)).' · Basic '.number_format((float) $structure->basic_salary, 2),
                    'owner' => 'Allowances '.number_format($structure->allowancesTotal(), 2).' · Deductions '.number_format($structure->deductionsTotal(), 2),
                    'updated' => optional($structure->effective_from)?->format('d M Y') ?: '—',
                    'status' => ucfirst($structure->status),
                ])->all(),
                $module === 'payroll' && $screen === 'payroll-run' => PayrollRun::query()->where('school_id', $school->getKey())->orderByDesc('period_year')->orderByDesc('period_month')->limit(50)->get()->map(fn (PayrollRun $run): array => [
                    'id' => $run->id,
                    'name' => $run->period_label,
                    'detail' => $run->employee_count.' employees · Net '.number_format((float) $run->net_total, 2),
                    'owner' => 'Gross '.number_format((float) $run->gross_total, 2),
                    'updated' => optional($run->generated_at)?->format('d M Y') ?: optional($run->updated_at)?->format('d M Y') ?: '—',
                    'status' => ucfirst($run->status),
                ])->all(),
                $module === 'payroll' && $screen === 'deductions' => Payslip::query()->where('school_id', $school->getKey())->with('payrollRun')->latest()->limit(100)->get()->map(fn (Payslip $payslip): array => [
                    'id' => $payslip->id,
                    'name' => $payslip->employee_name,
                    'detail' => collect($payslip->lines ?? [])->where('type', 'deduction')->pluck('name')->implode(', ') ?: 'No deductions',
                    'owner' => number_format((float) $payslip->deductions_total, 2),
                    'updated' => optional($payslip->payrollRun?->generated_at)?->format('d M Y') ?: optional($payslip->updated_at)?->format('d M Y') ?: '—',
                    'status' => ucfirst($payslip->status),
                ])->all(),
                $module === 'payroll' && $screen === 'approvals' => PayrollRun::query()->where('school_id', $school->getKey())->where('status', PayrollRun::STATUS_GENERATED)->orderByDesc('period_year')->orderByDesc('period_month')->limit(50)->get()->map(fn (PayrollRun $run): array => [
                    'id' => $run->id,
                    'name' => $run->period_label,
                    'detail' => $run->employee_count.' employees awaiting approval',
                    'owner' => 'Net '.number_format((float) $run->net_total, 2),
                    'updated' => optional($run->generated_at)?->format('d M Y') ?: '—',
                    'status' => 'Awaiting approval',
                ])->all(),
                $module === 'payroll' && $screen === 'payslip' => Payslip::query()->where('school_id', $school->getKey())->with('payrollRun')->latest()->limit(100)->get()->map(fn (Payslip $payslip): array => [
                    'id' => $payslip->id,
                    'name' => $payslip->employee_name,
                    'detail' => ($payslip->payrollRun?->period_label ?: 'Payroll').' · Gross '.number_format((float) $payslip->gross_salary, 2),
                    'owner' => 'Net '.number_format((float) $payslip->net_salary, 2),
                    'updated' => optional($payslip->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($payslip->status),
                ])->all(),
                $module === 'payroll' && $screen === 'payment-history' => Payslip::query()->where('school_id', $school->getKey())->where('status', Payslip::STATUS_PAID)->with('payrollRun')->latest('payment_date')->limit(100)->get()->map(fn (Payslip $payslip): array => [
                    'id' => $payslip->id,
                    'name' => $payslip->employee_name,
                    'detail' => ($payslip->payrollRun?->period_label ?: 'Payroll').($payslip->payment_reference ? ' · '.$payslip->payment_reference : ''),
                    'owner' => number_format((float) $payslip->net_salary, 2),
                    'updated' => optional($payslip->payment_date)?->format('d M Y') ?: '—',
                    'status' => 'Paid',
                ])->all(),
                $module === 'inventory' && $screen === 'items' => InventoryItem::query()->where('school_id', $school->getKey())->with(['category', 'warehouse'])->orderBy('name')->limit(100)->get()->map(fn (InventoryItem $item): array => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'detail' => trim($item->sku.($item->category?->name ? ' · '.$item->category->name : '').($item->warehouse?->name ? ' · '.$item->warehouse->name : '')),
                    'owner' => $item->onHand().' '.$item->unit.' on hand',
                    'updated' => optional($item->updated_at)->format('d M Y') ?: '—',
                    'status' => ! $item->is_active ? 'Inactive' : ($item->isLowStock() ? 'Low stock' : 'Active'),
                ])->all(),
                $module === 'inventory' && $screen === 'categories' => InventoryCategory::query()->where('school_id', $school->getKey())->withCount('items')->orderBy('name')->limit(100)->get()->map(fn (InventoryCategory $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'detail' => $category->description ?: '—',
                    'owner' => $category->items_count.' items',
                    'updated' => optional($category->updated_at)->format('d M Y') ?: '—',
                    'status' => $category->is_active ? 'Active' : 'Inactive',
                ])->all(),
                $module === 'inventory' && $screen === 'warehouses' => InventoryWarehouse::query()->where('school_id', $school->getKey())->withCount(['items', 'movements'])->orderBy('name')->limit(100)->get()->map(fn (InventoryWarehouse $warehouse): array => [
                    'id' => $warehouse->id,
                    'name' => $warehouse->name,
                    'detail' => $warehouse->location ?: '—',
                    'owner' => $warehouse->items_count.' items · '.$warehouse->movements_count.' movements',
                    'updated' => optional($warehouse->updated_at)->format('d M Y') ?: '—',
                    'status' => $warehouse->is_active ? 'Active' : 'Inactive',
                ])->all(),
                $module === 'inventory' && $screen === 'stock-movements' => StockMovement::query()->where('school_id', $school->getKey())->with(['item', 'warehouse'])->latest('moved_at')->latest('id')->limit(100)->get()->map(fn (StockMovement $movement): array => [
                    'id' => $movement->id,
                    'name' => $movement->item?->name ?: 'Item #'.$movement->inventory_item_id,
                    'detail' => ucfirst($movement->type).' · '.($movement->quantity > 0 ? '+' : '').$movement->quantity.($movement->item ? ' '.$movement->item->unit : ''),
                    'owner' => trim(($movement->warehouse?->name ?: 'Main stock').' · '.($movement->moved_at?->format('d M Y') ?: '')),
                    'updated' => optional($movement->moved_at)?->format('d M Y') ?: '—',
                    'status' => ucfirst($movement->type),
                ])->all(),
                $module === 'inventory' && $screen === 'purchase-orders' => PurchaseOrder::query()->where('school_id', $school->getKey())->with('supplier')->withCount('items')->latest('id')->limit(100)->get()->map(fn (PurchaseOrder $order): array => [
                    'id' => $order->id,
                    'name' => $order->po_number,
                    'detail' => trim(($order->supplier?->name ?: 'Supplier').' · '.$order->items_count.' lines'),
                    'owner' => number_format((float) $order->total_amount, 2),
                    'updated' => optional($order->order_date)?->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $order->status)),
                ])->all(),
                $module === 'inventory' && $screen === 'goods-receipts' => GoodsReceipt::query()->where('school_id', $school->getKey())->with('purchaseOrder')->latest('received_at')->latest('id')->limit(100)->get()->map(fn (GoodsReceipt $receipt): array => [
                    'id' => $receipt->id,
                    'name' => 'Receipt #'.$receipt->id,
                    'detail' => ($receipt->purchaseOrder?->po_number ?: 'Purchase order').' · '.count($receipt->lines ?? []).' lines',
                    'owner' => trim(($receipt->invoice_reference ? 'Invoice '.$receipt->invoice_reference : '').($receipt->invoice_amount !== null ? ' · '.number_format((float) $receipt->invoice_amount, 2) : '')) ?: '—',
                    'updated' => optional($receipt->received_at)?->format('d M Y') ?: '—',
                    'status' => 'Recorded',
                ])->all(),
                $module === 'inventory' && $screen === 'assets' => SchoolAsset::query()->where('school_id', $school->getKey())->with('assignedTo')->orderBy('asset_tag')->limit(100)->get()->map(fn (SchoolAsset $asset): array => [
                    'id' => $asset->id,
                    'name' => $asset->name,
                    'detail' => trim($asset->asset_tag.($asset->assignedTo?->name ? ' · '.$asset->assignedTo->name : '')),
                    'owner' => $asset->location ?: '—',
                    'updated' => optional($asset->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($asset->status),
                ])->all(),
                $module === 'hostel' && $screen === 'hostels' => Hostel::query()->where('school_id', $school->getKey())->with('warden')->withCount(['rooms', 'activeAllocations'])->orderBy('name')->limit(100)->get()->map(fn (Hostel $hostel): array => [
                    'id' => $hostel->id,
                    'name' => $hostel->name,
                    'detail' => trim(ucfirst($hostel->type).($hostel->location ? ' · '.$hostel->location : '').($hostel->warden?->name ? ' · Warden '.$hostel->warden->name : '')),
                    'owner' => $hostel->rooms_count.' rooms · '.$hostel->active_allocations_count.' residents',
                    'updated' => optional($hostel->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($hostel->status),
                ])->all(),
                $module === 'hostel' && in_array($screen, ['room-layout', 'bed-availability'], true) => HostelRoom::query()->where('school_id', $school->getKey())->with('hostel')->withCount('activeAllocations')->orderBy('room_number')->limit(100)->get()->map(fn (HostelRoom $room): array => [
                    'id' => $room->id,
                    'name' => ($room->hostel?->name ?: 'Hostel').' · Room '.$room->room_number,
                    'detail' => trim(($room->floor ? 'Floor '.$room->floor.' · ' : '').($room->room_type ? ucfirst($room->room_type).' · ' : '').$room->capacity.' beds'),
                    'owner' => $room->active_allocations_count.' occupied · '.max(0, $room->capacity - $room->active_allocations_count).' available',
                    'updated' => optional($room->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst($room->status),
                ])->all(),
                $module === 'hostel' && $screen === 'allocation' => HostelAllocation::query()->where('school_id', $school->getKey())->with(['hostel', 'room', 'student'])->latest('allocated_on')->latest('id')->limit(100)->get()->map(fn (HostelAllocation $allocation): array => [
                    'id' => $allocation->id,
                    'name' => $allocation->student?->full_name ?: 'Student #'.$allocation->student_id,
                    'detail' => trim(($allocation->hostel?->name ?: 'Hostel').' · Room '.($allocation->room?->room_number ?: '—').($allocation->bed_label ? ' · Bed '.$allocation->bed_label : '')),
                    'owner' => 'Since '.($allocation->allocated_on?->format('d M Y') ?: '—'),
                    'updated' => optional($allocation->checked_out_on)?->format('d M Y') ?: optional($allocation->updated_at)?->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $allocation->status)),
                ])->all(),
                $module === 'hostel' && $screen === 'attendance' => HostelAttendance::query()->where('school_id', $school->getKey())->with(['hostel', 'student'])->latest('attendance_date')->latest('id')->limit(100)->get()->map(fn (HostelAttendance $record): array => [
                    'id' => $record->id,
                    'name' => $record->student?->full_name ?: 'Student #'.$record->student_id,
                    'detail' => trim(($record->hostel?->name ?: 'Hostel').($record->in_time ? ' · In '.$record->in_time : '').($record->out_time ? ' · Out '.$record->out_time : '')),
                    'owner' => $record->attendance_date?->format('d M Y') ?: '—',
                    'updated' => optional($record->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $record->status)),
                ])->all(),
                $module === 'hostel' && $screen === 'mess' => MessMenu::query()->where('school_id', $school->getKey())->with('hostel')->latest('menu_date')->limit(100)->get()->map(fn (MessMenu $menu): array => [
                    'id' => $menu->id,
                    'name' => ucfirst($menu->meal_type).($menu->title ? ' · '.$menu->title : ''),
                    'detail' => trim(($menu->hostel?->name ?: 'All hostels').' · '.$menu->menu_date?->format('d M Y')),
                    'owner' => Str::limit($menu->items, 60),
                    'updated' => optional($menu->menu_date)?->format('d M Y') ?: '—',
                    'status' => 'Published',
                ])->all(),
                $module === 'hostel' && $screen === 'complaints' => HostelComplaint::query()->where('school_id', $school->getKey())->with(['hostel', 'student'])->latest()->limit(100)->get()->map(fn (HostelComplaint $complaint): array => [
                    'id' => $complaint->id,
                    'name' => $complaint->title,
                    'detail' => trim(ucfirst($complaint->category).' · '.($complaint->hostel?->name ?: 'Hostel').($complaint->student?->full_name ? ' · '.$complaint->student->full_name : '')),
                    'owner' => Str::limit($complaint->description, 60),
                    'updated' => optional($complaint->updated_at)->format('d M Y') ?: '—',
                    'status' => ucfirst(str_replace('_', ' ', $complaint->status)),
                ])->all(),
                default => $school->workspaceRecords()
                    ->where('module', $module)
                    ->where('screen', $screen)
                    ->latest()
                    ->limit(200)
                    ->get()
                    ->map(fn (WorkspaceRecord $record): array => [
                        'id' => $record->id,
                        'name' => $record->name,
                        'detail' => $record->detail ?: '—',
                        'owner' => $record->owner ?: '—',
                        'updated' => optional($record->updated_at)->format('d M Y') ?: '—',
                        'effective_date' => $record->effective_date?->format('Y-m-d'),
                        'status' => ucfirst(str_replace('_', ' ', $record->status)),
                        'raw_status' => $record->status,
                        'notes' => $record->notes,
                    ])->all(),
            };
        } catch (Throwable $e) {
            Log::warning('operations.records_unavailable', ['exception' => $e::class, 'message' => substr($e->getMessage(), 0, 500)]);

            return [];
        }
    }

    /** Build the settings users table with one role-assignment query per page. */
    private function settingsUsers(School $school, bool $canManageUsers): Paginator
    {
        $users = $school->users()
            ->whereIn('role', self::STAFF_USER_ROLES)
            ->orderBy('name')
            ->paginate(25);
        $userIds = collect($users->items())
            ->map(fn (User $user): int => (int) $user->getKey())
            ->all();
        $roleIdsByUser = $userIds === []
            ? collect()
            : UserRole::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $school->tenant_id)
                ->whereIn('user_id', $userIds)
                ->get(['user_id', 'role_id'])
                ->groupBy('user_id')
                ->map(fn ($assignments): array => $assignments->pluck('role_id')->map(fn ($id): int => (int) $id)->all());
        $actor = auth()->user();
        $canManageSchoolAdministrators = $actor instanceof User && $this->permissions->hasPlatformAccess($actor);

        return $users->through(fn (User $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            'detail' => $user->email,
            'owner' => ucfirst(str_replace('_', ' ', $user->role)),
            'updated' => $user->last_login_at?->format('d M Y H:i') ?: 'Never',
            'status' => $user->is_active ? 'Active' : 'Disabled',
            'can_disable' => $canManageUsers
                && $actor instanceof User
                && ! $actor->is($user)
                && ($user->role !== 'school_admin' || $canManageSchoolAdministrators),
            'role_ids' => $roleIdsByUser->get($user->getKey(), []),
            'role_slug' => $user->role,
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function communicationDeliveryHistory($school): array
    {
        $messageDeliveries = MessageDelivery::query()
            ->where('school_id', $school->getKey())
            ->with('message')
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (MessageDelivery $delivery): array => [
                'id' => $delivery->id,
                'name' => $delivery->recipient_label,
                'detail' => ($delivery->message?->subject ?? 'Message').' · '.ucfirst(str_replace('_', ' ', $delivery->channel)),
                'owner' => $delivery->failure_reason ?: '—',
                'updated' => $delivery->sent_at?->format('d M Y') ?: '—',
                'status' => ucfirst($delivery->status),
            ]);
        $notificationDeliveries = NotificationDeliveryLog::query()
            ->where('tenant_id', $school->tenant_id)
            ->where('school_id', $school->getKey())
            ->with('user')
            ->latest()
            ->limit(100)
            ->get()
            ->map(function (mixed $delivery): array {
                $sentAt = data_get($delivery, 'sent_at');
                $createdAt = data_get($delivery, 'created_at');
                $updatedAt = $sentAt ?: $createdAt;

                return [
                    'id' => 'notification-'.(string) data_get($delivery, 'id'),
                    'name' => data_get($delivery, 'user.name') ?: data_get($delivery, 'recipient') ?: 'Notification recipient',
                    'detail' => ((string) (data_get($delivery, 'subject') ?: 'Notification')).' · '.ucfirst(str_replace('_', ' ', (string) data_get($delivery, 'channel'))),
                    'owner' => data_get($delivery, 'failure_reason') ?: (data_get($delivery, 'template_key') ?: 'Automated notification'),
                    'updated' => $updatedAt instanceof \DateTimeInterface ? $updatedAt->format('d M Y') : '—',
                    'status' => ucfirst((string) data_get($delivery, 'status')),
                ];
            });

        return $messageDeliveries->concat($notificationDeliveries)
            ->sortByDesc('updated')
            ->take(100)
            ->values()
            ->all();
    }

    /** @return list<array<string, mixed>> */
    private function calendarRows(School $school): array
    {
        $holidays = AcademicHoliday::query()
            ->where('school_id', $school->getKey())
            ->whereDate('ends_on', '>=', now()->toDateString())
            ->orderBy('starts_on')
            ->limit(100)
            ->get()
            ->map(fn (AcademicHoliday $holiday): array => [
                'id' => 'holiday-'.$holiday->id,
                'name' => $holiday->name,
                'detail' => ($holiday->starts_on?->format('d M Y') ?: '—').' – '.($holiday->ends_on?->format('d M Y') ?: '—'),
                'owner' => ucfirst($holiday->type),
                'updated' => optional($holiday->updated_at)->format('d M Y') ?: '—',
                'status' => 'Scheduled',
                'sort_key' => $holiday->starts_on?->format('Y-m-d') ?: '9999-12-31',
            ]);
        $events = SchoolEvent::query()
            ->where('school_id', $school->getKey())
            ->where('status', SchoolEvent::STATUS_PUBLISHED)
            ->whereDate('event_date', '>=', now()->toDateString())
            ->orderBy('event_date')
            ->limit(100)
            ->get()
            ->map(fn (SchoolEvent $event): array => [
                'id' => 'event-'.$event->id,
                'name' => $event->title,
                'detail' => ($event->event_date?->format('d M Y') ?: '—').' · '.ucfirst($event->category),
                'owner' => 'Event',
                'updated' => optional($event->updated_at)->format('d M Y') ?: '—',
                'status' => 'Published',
                'sort_key' => $event->event_date?->format('Y-m-d') ?: '9999-12-31',
            ]);

        return $holidays
            ->concat($events)
            ->sortBy('sort_key')
            ->take(100)
            ->map(function (array $row): array {
                unset($row['sort_key']);

                return $row;
            })
            ->values()
            ->all();
    }
}
