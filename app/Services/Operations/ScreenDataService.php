<?php

namespace App\Services\Operations;

use App\Models\AcademicHoliday;
use App\Models\AdmissionEnquiry;
use App\Models\Announcement;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookLoan;
use App\Models\BookReservation;
use App\Models\Certificate;
use App\Models\CommunicationMessage;
use App\Models\CorrespondenceRecord;
use App\Models\Designation;
use App\Models\DocumentTemplate;
use App\Models\EmergencyContact;
use App\Models\EmployeeCertification;
use App\Models\EmployeeOffboarding;
use App\Models\EmployeeOnboarding;
use App\Models\EventParticipant;
use App\Models\FrontOfficeAppointment;
use App\Models\FrontOfficeComplaint;
use App\Models\GoodsReceipt;
use App\Models\HealthIncident;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelAttendance;
use App\Models\HostelComplaint;
use App\Models\HostelLeaveRequest;
use App\Models\HostelRoom;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryWarehouse;
use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Models\LeaveApplication;
use App\Models\MessageDelivery;
use App\Models\MessageTemplate;
use App\Models\MessMenu;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\PickupChangeRequest;
use App\Models\PurchaseOrder;
use App\Models\RouteStop;
use App\Models\SalaryStructure;
use App\Models\SchoolAsset;
use App\Models\SchoolEvent;
use App\Models\StockMovement;
use App\Models\Student;
use App\Models\StudentMedicalRecord;
use App\Models\StudentTransportAllocation;
use App\Models\Supplier;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketReply;
use App\Models\TransportDriver;
use App\Models\TransportRoute;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Models\VisitorPass;
use App\Services\CertificateService;
use App\Services\CommunicationService;
use App\Services\LibraryService;
use App\Services\PayrollService;
use App\Support\SchoolWorkspace;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Throwable;

/**
 * Loads the module-specific reference data that the operations index screen
 * passes to its view. Kept separate from OperationsController so each module's
 * data-loading logic is isolated, testable, and reusable.
 */
class ScreenDataService
{
    public function data(string $module, string $screen, $school): array
    {
        return match (true) {
            $module === 'library' => $this->libraryData($school),
            $module === 'transport' => $this->transportData(),
            $module === 'payroll' => $this->payrollData(),
            $module === 'inventory' => $this->inventoryData(),
            $module === 'hostel' => $this->hostelData(),
            $module === 'hr' => $this->hrData(),
            $module === 'front-office' => $this->frontOfficeData(),
            $module === 'communication' => $this->communicationData(),
            $module === 'events' => $this->eventsData(),
            $module === 'health' => $this->healthData(),
            $module === 'help-desk' => $this->helpDeskData(),
            in_array($module, ['certificates', 'id-cards'], true) => $this->certificateData(),
            default => [],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function libraryData($school): array
    {
        if (! $school->exists) {
            return $this->emptyLibraryData();
        }

        try {
            app(LibraryService::class)->sweepOverdue($school);
        } catch (Throwable) {
            // Library tables may not be migrated yet in older environments.
        }

        $libraryBooksQuery = Book::query()->where('school_id', $school->getKey())
            ->withCount(['copies', 'availableCopies'])
            ->orderBy('title');
        $inCatalogue = in_array(request()->route()->parameter('screen') ?? request('screen'), ['catalogue', 'add-book'], true);
        $libraryBooks = $inCatalogue
            ? $libraryBooksQuery->paginate(25)
            : $libraryBooksQuery->limit(200)->get();

        return [
            'libraryBooks' => $libraryBooks,
            'libraryCopies' => BookCopy::query()->where('school_id', $school->getKey())
                ->with('book')->orderBy('accession_number')->limit(200)->get(),
            'libraryReservations' => BookReservation::query()->where('school_id', $school->getKey())
                ->with('book')->orderBy('reserved_at')->limit(200)->get(),
            'libraryActiveLoans' => app(LibraryService::class)->activeLoans($school),
            'libraryBorrowers' => $this->libraryBorrowers($school),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function libraryBorrowers($school): array
    {
        try {
            $students = Student::query()->where('school_id', $school->getKey())
                ->orderBy('first_name')->limit(200)->get()
                ->map(fn (Student $student): array => [
                    'value' => BookLoan::BORROWER_STUDENT.':'.$student->getKey(),
                    'label' => $student->full_name.' ('.($student->class_name ?: 'Student').')',
                ]);
            $staff = User::query()->where('school_id', $school->getKey())->where('is_active', true)
                ->orderBy('name')->limit(200)->get()
                ->map(fn (User $user): array => [
                    'value' => BookLoan::BORROWER_USER.':'.$user->getKey(),
                    'label' => $user->name.' ('.ucfirst(str_replace('_', ' ', (string) $user->role)).')',
                ]);

            return $students->concat($staff)->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyLibraryData(): array
    {
        return [
            'libraryBooks' => collect(),
            'libraryCopies' => collect(),
            'libraryReservations' => collect(),
            'libraryActiveLoans' => collect(),
            'libraryBorrowers' => collect(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transportData(): array
    {
        $school = app(SchoolWorkspace::class)->current();
        if (! $school->exists) {
            return $this->emptyTransportData();
        }

        try {
            $transportSelectedRouteId = Request::integer('route_id') ?: null;
            $transportVehicles = Vehicle::query()->where('school_id', $school->getKey())->orderBy('registration_number')->limit(200)->get();
            $transportDrivers = TransportDriver::query()->where('school_id', $school->getKey())->orderBy('name')->limit(200)->get();
            $transportRoutes = TransportRoute::query()->where('school_id', $school->getKey())
                ->with(['vehicle', 'driver'])->withCount(['stops', 'activeAllocations'])->orderBy('name')->limit(200)->get();
            $stopsQuery = RouteStop::query()->where('school_id', $school->getKey())->with('transportRoute')->orderBy('sequence');
            if ($transportSelectedRouteId) {
                $stopsQuery->where('transport_route_id', $transportSelectedRouteId);
            }
            $transportStops = $stopsQuery->limit(300)->get();
            $transportAllocations = StudentTransportAllocation::query()->where('school_id', $school->getKey())
                ->with(['student', 'transportRoute', 'routeStop'])->latest()->limit(200)->get();
            $transportMaintenance = VehicleMaintenance::query()->where('school_id', $school->getKey())
                ->with('vehicle')->latest('serviced_on')->limit(200)->get();
            $transportStudents = Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(200)->get();

            return [
                'transportVehicles' => $transportVehicles,
                'transportDrivers' => $transportDrivers,
                'transportRoutes' => $transportRoutes,
                'transportStops' => $transportStops,
                'transportAllocations' => $transportAllocations,
                'transportMaintenance' => $transportMaintenance,
                'transportStudents' => $transportStudents,
                'transportSelectedRouteId' => $transportSelectedRouteId,
            ];
        } catch (Throwable) {
            return $this->emptyTransportData();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyTransportData(): array
    {
        return [
            'transportVehicles' => collect(),
            'transportDrivers' => collect(),
            'transportRoutes' => collect(),
            'transportStops' => collect(),
            'transportAllocations' => collect(),
            'transportMaintenance' => collect(),
            'transportStudents' => collect(),
            'transportSelectedRouteId' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payrollData(): array
    {
        $school = app(SchoolWorkspace::class)->current();
        if (! $school->exists) {
            return $this->emptyPayrollData();
        }

        try {
            $payrollService = app(PayrollService::class);
            $payrollSelectedPayslipId = Request::integer('payslip_id') ?: null;
            $payrollEmployees = $payrollService->employees($school);
            $payrollStructures = SalaryStructure::query()->where('school_id', $school->getKey())
                ->with('user')->orderByDesc('effective_from')->limit(200)->get();
            $payrollRuns = PayrollRun::query()->where('school_id', $school->getKey())
                ->withCount('payslips')->orderByDesc('period_year')->orderByDesc('period_month')->limit(50)->get();
            $payrollPayslips = Payslip::query()->where('school_id', $school->getKey())
                ->with('payrollRun')->latest()->limit(100)->get();
            $payrollSelectedPayslip = $payrollPayslips->firstWhere('id', $payrollSelectedPayslipId)
                ?? Payslip::query()->where('school_id', $school->getKey())->whereKey($payrollSelectedPayslipId)->with('payrollRun')->first();

            return [
                'payrollEmployees' => $payrollEmployees,
                'payrollStructures' => $payrollStructures,
                'payrollRuns' => $payrollRuns,
                'payrollPayslips' => $payrollPayslips,
                'payrollSelectedPayslip' => $payrollSelectedPayslip,
                'payrollSelectedPayslipId' => $payrollSelectedPayslipId,
            ];
        } catch (Throwable) {
            return $this->emptyPayrollData();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyPayrollData(): array
    {
        return [
            'payrollEmployees' => collect(),
            'payrollStructures' => collect(),
            'payrollRuns' => collect(),
            'payrollPayslips' => collect(),
            'payrollSelectedPayslip' => null,
            'payrollSelectedPayslipId' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function inventoryData(): array
    {
        $school = app(SchoolWorkspace::class)->current();
        if (! $school->exists) {
            return $this->emptyInventoryData();
        }

        try {
            $inventoryCategories = InventoryCategory::query()->where('school_id', $school->getKey())->withCount('items')->orderBy('name')->limit(200)->get();
            $inventoryWarehouses = InventoryWarehouse::query()->where('school_id', $school->getKey())->withCount(['items', 'movements'])->orderBy('name')->limit(200)->get();
            $inventorySuppliers = Supplier::query()->where('school_id', $school->getKey())->orderBy('name')->limit(200)->get();
            $inventoryItems = InventoryItem::query()->where('school_id', $school->getKey())
                ->with(['category', 'warehouse', 'supplier'])
                ->withSum('movements as movements_sum_quantity', 'quantity')
                ->orderBy('name')->limit(300)->get();
            $inventoryItems->each(fn (InventoryItem $item) => $item->setAttribute('on_hand', $item->onHand()));
            $inventoryMovements = StockMovement::query()->where('school_id', $school->getKey())
                ->with(['item', 'warehouse', 'performer'])->latest('moved_at')->latest('id')->limit(200)->get();
            $inventoryPurchaseOrders = PurchaseOrder::query()->where('school_id', $school->getKey())
                ->with(['supplier', 'items.item'])->withCount('receipts')->latest('id')->limit(100)->get();
            $inventoryReceipts = GoodsReceipt::query()->where('school_id', $school->getKey())
                ->with(['purchaseOrder', 'receiver'])->latest('received_at')->latest('id')->limit(100)->get();
            $inventoryAssets = SchoolAsset::query()->where('school_id', $school->getKey())
                ->with(['item', 'assignedTo'])->orderBy('asset_tag')->limit(200)->get();
            $inventoryUsers = User::query()->where('school_id', $school->getKey())->where('is_active', true)->orderBy('name')->limit(200)->get();

            return [
                'inventoryCategories' => $inventoryCategories,
                'inventoryWarehouses' => $inventoryWarehouses,
                'inventorySuppliers' => $inventorySuppliers,
                'inventoryItems' => $inventoryItems,
                'inventoryMovements' => $inventoryMovements,
                'inventoryPurchaseOrders' => $inventoryPurchaseOrders,
                'inventoryReceipts' => $inventoryReceipts,
                'inventoryAssets' => $inventoryAssets,
                'inventoryUsers' => $inventoryUsers,
            ];
        } catch (Throwable $e) {
            Log::warning('operations.inventory_unavailable', ['exception' => $e::class, 'message' => substr($e->getMessage(), 0, 500)]);

            return $this->emptyInventoryData();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyInventoryData(): array
    {
        return [
            'inventoryCategories' => collect(),
            'inventoryWarehouses' => collect(),
            'inventorySuppliers' => collect(),
            'inventoryItems' => collect(),
            'inventoryMovements' => collect(),
            'inventoryPurchaseOrders' => collect(),
            'inventoryReceipts' => collect(),
            'inventoryAssets' => collect(),
            'inventoryUsers' => collect(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function hostelData(): array
    {
        $school = app(SchoolWorkspace::class)->current();
        if (! $school->exists) {
            return $this->emptyHostelData();
        }

        try {
            $hostelHostels = Hostel::query()->where('school_id', $school->getKey())->with('warden')
                ->withCount(['rooms', 'activeAllocations'])->orderBy('name')->limit(200)->get();
            $hostelRooms = HostelRoom::query()->where('school_id', $school->getKey())->with('hostel')
                ->withCount('activeAllocations')->orderBy('room_number')->limit(300)->get();
            $hostelAllocations = HostelAllocation::query()->where('school_id', $school->getKey())
                ->with(['hostel', 'room', 'student'])->latest('allocated_on')->latest('id')->limit(200)->get();
            $hostelAttendance = HostelAttendance::query()->where('school_id', $school->getKey())
                ->with(['hostel', 'student', 'marker'])->latest('attendance_date')->latest('id')->limit(200)->get();
            $hostelMessMenus = MessMenu::query()->where('school_id', $school->getKey())
                ->with('hostel')->latest('menu_date')->limit(100)->get();
            $hostelComplaints = HostelComplaint::query()->where('school_id', $school->getKey())
                ->with(['hostel', 'student', 'submitter', 'resolver'])->latest()->limit(100)->get();
            $hostelLeaveRequests = HostelLeaveRequest::query()->where('school_id', $school->getKey())
                ->with(['student', 'allocation.room', 'reviewer'])->latest('starts_on')->limit(100)->get();
            $hostelStudents = Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(300)->get();
            $hostelUsers = User::query()->where('school_id', $school->getKey())->where('is_active', true)->orderBy('name')->limit(200)->get();

            return [
                'hostelHostels' => $hostelHostels,
                'hostelRooms' => $hostelRooms,
                'hostelAllocations' => $hostelAllocations,
                'hostelAttendance' => $hostelAttendance,
                'hostelMessMenus' => $hostelMessMenus,
                'hostelComplaints' => $hostelComplaints,
                'hostelLeaveRequests' => $hostelLeaveRequests,
                'hostelStudents' => $hostelStudents,
                'hostelUsers' => $hostelUsers,
            ];
        } catch (Throwable) {
            return $this->emptyHostelData();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyHostelData(): array
    {
        return [
            'hostelHostels' => collect(),
            'hostelRooms' => collect(),
            'hostelAllocations' => collect(),
            'hostelAttendance' => collect(),
            'hostelMessMenus' => collect(),
            'hostelComplaints' => collect(),
            'hostelLeaveRequests' => collect(),
            'hostelStudents' => collect(),
            'hostelUsers' => collect(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function hrData(): array
    {
        $school = app(SchoolWorkspace::class)->current();
        if (! $school->exists) {
            return $this->emptyHrData();
        }

        try {
            $hrEmployees = User::query()->where('school_id', $school->getKey())->whereIn('role', ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin', 'school_owner'])
                ->with(['department', 'designation'])->orderBy('name')->limit(300)->get();
            $hrDesignations = Designation::query()->where('school_id', $school->getKey())->with('department')->withCount('users')->orderBy('name')->limit(200)->get();
            $hrOnboardings = EmployeeOnboarding::query()->where('school_id', $school->getKey())->with(['user', 'mentor', 'tasks'])->latest('start_date')->limit(200)->get();
            $hrOffboardings = EmployeeOffboarding::query()->where('school_id', $school->getKey())->with(['user', 'initiator', 'reviewer'])->latest('last_working_day')->limit(200)->get();
            $hrCertifications = EmployeeCertification::query()->where('school_id', $school->getKey())->with('user')->latest('expires_on')->limit(200)->get();
            $hrLeaves = LeaveApplication::query()->where('school_id', $school->getKey())->whereNotNull('employee_id')
                ->with(['employee.department', 'employee.designation'])->latest('starts_on')->limit(200)->get();
            $hrJobOpenings = JobOpening::query()->where('school_id', $school->getKey())->with(['department', 'creator'])->withCount('applications')->latest()->limit(200)->get();
            $hrJobApplications = JobApplication::query()->where('school_id', $school->getKey())->with(['jobOpening', 'reviewer'])->latest('applied_at')->latest('id')->limit(200)->get();
            $selectedEmployeeId = Request::integer('employee_id');
            $hrSelectedEmployee = null;
            if ($selectedEmployeeId > 0) {
                $hrSelectedEmployee = $hrEmployees->firstWhere('id', $selectedEmployeeId);
            }
            $hrSelectedEmployee ??= $hrEmployees->first();
            $hrSelectedEmployee?->load(['certifications', 'onboardings.tasks', 'offboardings', 'teacherProfile', 'leaveApplications']);

            return [
                'hrEmployees' => $hrEmployees,
                'hrDesignations' => $hrDesignations,
                'hrOnboardings' => $hrOnboardings,
                'hrOffboardings' => $hrOffboardings,
                'hrCertifications' => $hrCertifications,
                'hrLeaves' => $hrLeaves,
                'hrJobOpenings' => $hrJobOpenings,
                'hrJobApplications' => $hrJobApplications,
                'hrSelectedEmployee' => $hrSelectedEmployee,
            ];
        } catch (Throwable) {
            return $this->emptyHrData();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyHrData(): array
    {
        return [
            'hrEmployees' => collect(),
            'hrDesignations' => collect(),
            'hrOnboardings' => collect(),
            'hrOffboardings' => collect(),
            'hrCertifications' => collect(),
            'hrLeaves' => collect(),
            'hrJobOpenings' => collect(),
            'hrJobApplications' => collect(),
            'hrSelectedEmployee' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function frontOfficeData(): array
    {
        $school = app(SchoolWorkspace::class)->current();
        if (! $school->exists) {
            return $this->emptyFrontOfficeData();
        }

        try {
            $foEnquiries = AdmissionEnquiry::query()->where('school_id', $school->getKey())->with('branch')->latest()->limit(200)->get();
            $foVisitorPasses = VisitorPass::query()->where('school_id', $school->getKey())->with(['host', 'student', 'creator'])->latest('expected_at')->latest('id')->limit(200)->get();
            $foAppointments = FrontOfficeAppointment::query()->where('school_id', $school->getKey())->with(['student', 'host', 'creator'])->orderBy('scheduled_at')->latest('id')->limit(200)->get();
            $foComplaints = FrontOfficeComplaint::query()->where('school_id', $school->getKey())->with(['student', 'assignee', 'resolver', 'creator'])->latest()->limit(200)->get();
            $foCorrespondence = CorrespondenceRecord::query()->where('school_id', $school->getKey())->with('filer')->latest('correspondent_date')->latest('id')->limit(200)->get();
            $foPickupRequests = PickupChangeRequest::query()->where('school_id', $school->getKey())->with(['student', 'reviewer', 'creator'])->latest('requested_date')->latest('id')->limit(200)->get();
            $foStudents = Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(300)->get();
            $foUsers = User::query()->where('school_id', $school->getKey())->where('is_active', true)->orderBy('name')->limit(200)->get();

            return [
                'foEnquiries' => $foEnquiries,
                'foVisitorPasses' => $foVisitorPasses,
                'foAppointments' => $foAppointments,
                'foComplaints' => $foComplaints,
                'foCorrespondence' => $foCorrespondence,
                'foPickupRequests' => $foPickupRequests,
                'foStudents' => $foStudents,
                'foUsers' => $foUsers,
            ];
        } catch (Throwable) {
            return $this->emptyFrontOfficeData();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyFrontOfficeData(): array
    {
        return [
            'foEnquiries' => collect(),
            'foVisitorPasses' => collect(),
            'foAppointments' => collect(),
            'foComplaints' => collect(),
            'foCorrespondence' => collect(),
            'foPickupRequests' => collect(),
            'foStudents' => collect(),
            'foUsers' => collect(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function communicationData(): array
    {
        $school = app(SchoolWorkspace::class)->current();
        if (! $school->exists) {
            return $this->emptyCommunicationData();
        }

        try {
            $commService = app(CommunicationService::class);
            $commPreviews = [];
            foreach (Announcement::AUDIENCES as $audience) {
                $commPreviews[$audience] = $commService->recipientPreview($school, $audience);
            }
            $commAnnouncements = Announcement::query()->where('school_id', $school->getKey())->with('creator')->latest('published_at')->latest()->limit(200)->get();
            $commTemplates = MessageTemplate::query()->where('school_id', $school->getKey())->with('creator')->orderBy('name')->limit(200)->get();
            $commMessages = CommunicationMessage::query()->where('school_id', $school->getKey())->with(['template', 'sender'])->latest()->limit(200)->get();
            $commDeliveries = MessageDelivery::query()->where('school_id', $school->getKey())->with(['message', 'recipientUser', 'recipientStudent'])->latest()->limit(200)->get();
            $commInbox = MessageDelivery::query()->where('school_id', $school->getKey())->where('recipient_user_id', auth()->id())->with('message')->latest()->limit(200)->get();

            return [
                'commAnnouncements' => $commAnnouncements,
                'commTemplates' => $commTemplates,
                'commMessages' => $commMessages,
                'commDeliveries' => $commDeliveries,
                'commInbox' => $commInbox,
                'commPreviews' => $commPreviews,
            ];
        } catch (Throwable) {
            return $this->emptyCommunicationData();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyCommunicationData(): array
    {
        return [
            'commAnnouncements' => collect(),
            'commTemplates' => collect(),
            'commMessages' => collect(),
            'commDeliveries' => collect(),
            'commInbox' => collect(),
            'commPreviews' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function eventsData(): array
    {
        $school = app(SchoolWorkspace::class)->current();
        if (! $school->exists) {
            return $this->emptyEventsData();
        }

        try {
            $evEvents = SchoolEvent::query()->where('school_id', $school->getKey())->with(['organizer', 'creator'])->withCount('participants')->orderBy('event_date')->latest('id')->limit(200)->get();
            $evParticipants = EventParticipant::query()->where('school_id', $school->getKey())->with(['event', 'student', 'user'])->latest()->limit(300)->get();
            $evHolidays = AcademicHoliday::query()->where('school_id', $school->getKey())->with(['branch', 'academicYear'])->orderBy('starts_on')->limit(200)->get();
            $evStudents = Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(300)->get();
            $evUsers = User::query()->where('school_id', $school->getKey())->where('is_active', true)->orderBy('name')->limit(200)->get();

            return [
                'evEvents' => $evEvents,
                'evParticipants' => $evParticipants,
                'evHolidays' => $evHolidays,
                'evStudents' => $evStudents,
                'evUsers' => $evUsers,
            ];
        } catch (Throwable) {
            return $this->emptyEventsData();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyEventsData(): array
    {
        return [
            'evEvents' => collect(),
            'evParticipants' => collect(),
            'evHolidays' => collect(),
            'evStudents' => collect(),
            'evUsers' => collect(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function healthData(): array
    {
        $school = app(SchoolWorkspace::class)->current();
        if (! $school->exists) {
            return $this->emptyHealthData();
        }

        try {
            $healthMedicalRecords = StudentMedicalRecord::query()->where('school_id', $school->getKey())->with(['student', 'recorder'])->latest()->limit(200)->get();
            $healthVisits = ClinicVisit::query()->where('school_id', $school->getKey())->with(['student', 'attendingUser', 'recorder'])->latest('visited_at')->limit(200)->get();
            $healthIncidents = HealthIncident::query()->where('school_id', $school->getKey())->with(['student', 'user', 'reporter'])->latest('incident_at')->limit(200)->get();
            $healthContacts = EmergencyContact::query()->where('school_id', $school->getKey())->with(['student', 'creator'])->orderByDesc('is_primary')->latest()->limit(300)->get();
            $healthStudents = Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(300)->get();
            $healthUsers = User::query()->where('school_id', $school->getKey())->where('is_active', true)->orderBy('name')->limit(200)->get();

            return [
                'healthMedicalRecords' => $healthMedicalRecords,
                'healthVisits' => $healthVisits,
                'healthIncidents' => $healthIncidents,
                'healthContacts' => $healthContacts,
                'healthStudents' => $healthStudents,
                'healthUsers' => $healthUsers,
            ];
        } catch (Throwable) {
            return $this->emptyHealthData();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyHealthData(): array
    {
        return [
            'healthMedicalRecords' => collect(),
            'healthVisits' => collect(),
            'healthIncidents' => collect(),
            'healthContacts' => collect(),
            'healthStudents' => collect(),
            'healthUsers' => collect(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function helpDeskData(): array
    {
        $school = app(SchoolWorkspace::class)->current();
        if (! $school->exists) {
            return $this->emptyHelpDeskData();
        }

        try {
            $hdTickets = SupportTicket::query()->where('school_id', $school->getKey())->with(['requester', 'assignee'])->withCount(['replies', 'attachments'])->latest()->limit(200)->get();
            $hdReplies = SupportTicketReply::query()->whereHas('ticket', fn ($query) => $query->where('school_id', $school->getKey()))->with(['ticket', 'author'])->latest()->limit(300)->get();
            $hdAttachments = SupportTicketAttachment::query()->whereHas('ticket', fn ($query) => $query->where('school_id', $school->getKey()))->with(['ticket', 'uploader'])->latest()->limit(300)->get();
            $hdUsers = User::query()->where('school_id', $school->getKey())->where('is_active', true)->orderBy('name')->limit(300)->get();

            return [
                'hdTickets' => $hdTickets,
                'hdReplies' => $hdReplies,
                'hdAttachments' => $hdAttachments,
                'hdUsers' => $hdUsers,
            ];
        } catch (Throwable) {
            return $this->emptyHelpDeskData();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyHelpDeskData(): array
    {
        return [
            'hdTickets' => collect(),
            'hdReplies' => collect(),
            'hdAttachments' => collect(),
            'hdUsers' => collect(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function certificateData(): array
    {
        $school = app(SchoolWorkspace::class)->current();
        if (! $school->exists) {
            return [
                'certTemplates' => collect(),
                'certificates' => collect(),
                'certStudents' => collect(),
                'certificateTypes' => CertificateService::TYPES,
                'activeTemplates' => collect(),
                'idCardTemplates' => collect(),
            ];
        }

        try {
            $certTemplates = DocumentTemplate::query()->where('school_id', $school->getKey())->latest()->limit(200)->get();
            $certificates = Certificate::query()->where('school_id', $school->getKey())->with(['student', 'template', 'generator'])->latest()->limit(200)->get();
            $certStudents = Student::query()->where('school_id', $school->getKey())->orderBy('first_name')->limit(300)->get();

            return [
                'certTemplates' => $certTemplates,
                'certificates' => $certificates,
                'certStudents' => $certStudents,
                'certificateTypes' => CertificateService::TYPES,
                'activeTemplates' => $certTemplates->where('type', 'certificate')->where('status', 'active')->values(),
                'idCardTemplates' => $certTemplates->where('type', 'id-card')->values(),
            ];
        } catch (Throwable) {
            return [
                'certTemplates' => collect(),
                'certificates' => collect(),
                'certStudents' => collect(),
                'certificateTypes' => CertificateService::TYPES,
                'activeTemplates' => collect(),
                'idCardTemplates' => collect(),
            ];
        }
    }
}
