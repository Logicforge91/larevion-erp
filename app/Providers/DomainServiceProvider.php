<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Academics\Commands\ActivateAcademicYearCommand;
use App\Application\Academics\Commands\CreateAcademicClassCommand;
use App\Application\Academics\Commands\CreateAcademicTermCommand;
use App\Application\Academics\Commands\CreateAcademicYearCommand;
use App\Application\Academics\Commands\CreateSubjectCommand;
use App\Application\Academics\Queries\GetAcademicYearQuery;
use App\Application\Academics\Queries\ListAcademicClassesQuery;
use App\Application\Academics\Queries\ListAcademicTermsQuery;
use App\Application\Academics\Queries\ListAcademicYearsQuery;
use App\Application\Academics\Queries\ListSubjectsQuery;
use App\Application\Academics\Services\AcademicsCommandHandler;
use App\Application\Academics\Services\AcademicsQueryHandler;
use App\Application\Admissions\Commands\ApproveAdmissionApplicationCommand;
use App\Application\Admissions\Commands\RejectAdmissionApplicationCommand;
use App\Application\Admissions\Commands\SubmitAdmissionApplicationCommand;
use App\Application\Admissions\Queries\GetAdmissionApplicationQuery;
use App\Application\Admissions\Queries\ListAdmissionApplicationsQuery;
use App\Application\Admissions\Services\AdmissionApplicationCommandHandler;
use App\Application\Admissions\Services\AdmissionApplicationQueryHandler;
use App\Application\Attendance\Commands\CancelAttendanceSessionCommand;
use App\Application\Attendance\Commands\CompleteAttendanceSessionCommand;
use App\Application\Attendance\Commands\MarkAttendanceCommand;
use App\Application\Attendance\Commands\ScheduleAttendanceSessionCommand;
use App\Application\Attendance\Commands\StartAttendanceSessionCommand;
use App\Application\Attendance\Queries\GetAttendanceSessionQuery;
use App\Application\Attendance\Queries\GetStudentAttendanceQuery;
use App\Application\Attendance\Queries\ListAttendanceSessionsQuery;
use App\Application\Attendance\Services\AttendanceCommandHandler;
use App\Application\Attendance\Services\AttendanceQueryHandler;
use App\Application\Finance\Commands\ApplyFeePaymentCommand;
use App\Application\Finance\Commands\CreateChartOfAccountCommand;
use App\Application\Finance\Commands\CreateFeeInvoiceCommand;
use App\Application\Finance\Commands\CreateFeeStructureCommand;
use App\Application\Finance\Queries\GetFeeInvoiceQuery;
use App\Application\Finance\Queries\ListChartOfAccountsQuery;
use App\Application\Finance\Queries\ListFeeInvoicesQuery;
use App\Application\Finance\Queries\ListFeePaymentsQuery;
use App\Application\Finance\Queries\ListFeeStructuresQuery;
use App\Application\Finance\Services\FinanceCommandHandler;
use App\Application\Finance\Services\FinanceQueryHandler;
use App\Application\HR\Commands\ApproveLeaveApplicationCommand;
use App\Application\HR\Commands\CreateDepartmentCommand;
use App\Application\HR\Commands\CreateDesignationCommand;
use App\Application\HR\Commands\CreateEmployeeCommand;
use App\Application\HR\Commands\CreateLeaveApplicationCommand;
use App\Application\HR\Commands\PromoteEmployeeCommand;
use App\Application\HR\Commands\RejectLeaveApplicationCommand;
use App\Application\HR\Commands\TerminateEmployeeCommand;
use App\Application\HR\Commands\UpdateDepartmentCommand;
use App\Application\HR\Commands\UpdateDesignationCommand;
use App\Application\HR\Commands\UpdateEmployeeCommand;
use App\Application\HR\Queries\GetDepartmentQuery;
use App\Application\HR\Queries\GetDesignationQuery;
use App\Application\HR\Queries\GetEmployeeQuery;
use App\Application\HR\Queries\GetLeaveApplicationQuery;
use App\Application\HR\Queries\ListDepartmentsQuery;
use App\Application\HR\Queries\ListDesignationsQuery;
use App\Application\HR\Queries\ListEmployeesQuery;
use App\Application\HR\Queries\ListLeaveApplicationsQuery;
use App\Application\HR\Services\Handlers\ApproveLeaveApplicationHandler;
use App\Application\HR\Services\Handlers\CreateDepartmentHandler;
use App\Application\HR\Services\Handlers\CreateDesignationHandler;
use App\Application\HR\Services\Handlers\CreateEmployeeHandler;
use App\Application\HR\Services\Handlers\CreateLeaveApplicationHandler;
use App\Application\HR\Services\Handlers\GetDepartmentHandler;
use App\Application\HR\Services\Handlers\GetDesignationHandler;
use App\Application\HR\Services\Handlers\GetEmployeeHandler;
use App\Application\HR\Services\Handlers\GetLeaveApplicationHandler;
use App\Application\HR\Services\Handlers\ListDepartmentsHandler;
use App\Application\HR\Services\Handlers\ListDesignationsHandler;
use App\Application\HR\Services\Handlers\ListEmployeesHandler;
use App\Application\HR\Services\Handlers\ListLeaveApplicationsHandler;
use App\Application\HR\Services\Handlers\PromoteEmployeeHandler;
use App\Application\HR\Services\Handlers\RejectLeaveApplicationHandler;
use App\Application\HR\Services\Handlers\TerminateEmployeeHandler;
use App\Application\HR\Services\Handlers\UpdateDepartmentHandler;
use App\Application\HR\Services\Handlers\UpdateDesignationHandler;
use App\Application\HR\Services\Handlers\UpdateEmployeeHandler;
use App\Application\Identity\Commands\AssignRoleCommand;
use App\Application\Identity\Commands\CreateUserCommand;
use App\Application\Identity\Queries\FindUserByEmailQuery;
use App\Application\Identity\Queries\GetUserQuery;
use App\Application\Identity\Services\UserCommandHandler;
use App\Application\Identity\Services\UserQueryHandler;
use App\Application\Payroll\Commands\ApprovePayslipCommand;
use App\Application\Payroll\Commands\CreateEmployeeSalaryStructureCommand;
use App\Application\Payroll\Commands\CreatePayrollRunCommand;
use App\Application\Payroll\Commands\CreateSalaryComponentCommand;
use App\Application\Payroll\Commands\MarkPayslipPaidCommand;
use App\Application\Payroll\Commands\ProcessPayrollRunCommand;
use App\Application\Payroll\Commands\UpdateEmployeeSalaryStructureCommand;
use App\Application\Payroll\Commands\UpdateSalaryComponentCommand;
use App\Application\Payroll\Queries\GetEmployeeSalaryStructureQuery;
use App\Application\Payroll\Queries\GetPayrollRunQuery;
use App\Application\Payroll\Queries\GetPayslipQuery;
use App\Application\Payroll\Queries\GetSalaryComponentQuery;
use App\Application\Payroll\Queries\ListEmployeeSalaryStructuresQuery;
use App\Application\Payroll\Queries\ListPayrollRunsQuery;
use App\Application\Payroll\Queries\ListPayslipsQuery;
use App\Application\Payroll\Queries\ListSalaryComponentsQuery;
use App\Application\Payroll\Services\Handlers\ApprovePayslipHandler;
use App\Application\Payroll\Services\Handlers\CreateEmployeeSalaryStructureHandler;
use App\Application\Payroll\Services\Handlers\CreatePayrollRunHandler;
use App\Application\Payroll\Services\Handlers\CreateSalaryComponentHandler;
use App\Application\Payroll\Services\Handlers\GetEmployeeSalaryStructureHandler;
use App\Application\Payroll\Services\Handlers\GetPayrollRunHandler;
use App\Application\Payroll\Services\Handlers\GetPayslipHandler;
use App\Application\Payroll\Services\Handlers\GetSalaryComponentHandler;
use App\Application\Payroll\Services\Handlers\ListEmployeeSalaryStructuresHandler;
use App\Application\Payroll\Services\Handlers\ListPayrollRunsHandler;
use App\Application\Payroll\Services\Handlers\ListPayslipsHandler;
use App\Application\Payroll\Services\Handlers\ListSalaryComponentsHandler;
use App\Application\Payroll\Services\Handlers\MarkPayslipPaidHandler;
use App\Application\Payroll\Services\Handlers\ProcessPayrollRunHandler;
use App\Application\Payroll\Services\Handlers\UpdateEmployeeSalaryStructureHandler;
use App\Application\Payroll\Services\Handlers\UpdateSalaryComponentHandler;
use App\Application\Shared\Kernel\CommandBus;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Shared\Kernel\QueryBus;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Students\Commands\EnrollStudentCommand;
use App\Application\Students\Commands\GraduateStudentCommand;
use App\Application\Students\Commands\PromoteStudentCommand;
use App\Application\Students\Commands\TransferStudentCommand;
use App\Application\Students\Queries\GetStudentQuery;
use App\Application\Students\Queries\ListStudentsQuery;
use App\Application\Students\Services\StudentCommandHandler;
use App\Application\Students\Services\StudentQueryHandler;
use App\Application\Tenancy\Commands\ActivateTenantCommand;
use App\Application\Tenancy\Commands\CreateTenantCommand;
use App\Application\Tenancy\Commands\SuspendTenantCommand;
use App\Application\Tenancy\Queries\FindTenantByDomainQuery;
use App\Application\Tenancy\Queries\GetTenantQuery;
use App\Application\Tenancy\Services\TenantCommandHandler;
use App\Application\Tenancy\Services\TenantQueryHandler;
use App\Domain\Academics\Repositories\AcademicClassRepository;
use App\Domain\Academics\Repositories\AcademicTermRepository;
use App\Domain\Academics\Repositories\AcademicYearRepository;
use App\Domain\Academics\Repositories\SubjectRepository;
use App\Domain\Admissions\Repositories\AdmissionApplicationRepository;
use App\Domain\Attendance\Repositories\AttendancePolicyRepository;
use App\Domain\Attendance\Repositories\AttendanceRecordRepository;
use App\Domain\Attendance\Repositories\AttendanceSessionRepository;
use App\Domain\Finance\Repositories\ChartOfAccountRepository;
use App\Domain\Finance\Repositories\FeeInvoiceRepository;
use App\Domain\Finance\Repositories\FeePaymentRepository;
use App\Domain\Finance\Repositories\FeeStructureRepository;
use App\Domain\HR\Repositories\DepartmentRepository;
use App\Domain\HR\Repositories\DesignationRepository;
use App\Domain\HR\Repositories\EmployeeRepository;
use App\Domain\HR\Repositories\LeaveApplicationRepository;
use App\Domain\Identity\Repositories\PermissionRepository;
use App\Domain\Identity\Repositories\RoleRepository;
use App\Domain\Identity\Repositories\UserRepository;
use App\Domain\Payroll\Repositories\EmployeeSalaryStructureRepository;
use App\Domain\Payroll\Repositories\PayrollRunRepository;
use App\Domain\Payroll\Repositories\PayslipRepository;
use App\Domain\Payroll\Repositories\SalaryComponentRepository;
use App\Domain\Students\Repositories\StudentRepository;
use App\Domain\Tenancy\Repositories\TenantRepository;
use App\Infrastructure\Persistence\Academics\EloquentAcademicClassRepository;
use App\Infrastructure\Persistence\Academics\EloquentAcademicTermRepository;
use App\Infrastructure\Persistence\Academics\EloquentAcademicYearRepository;
use App\Infrastructure\Persistence\Academics\EloquentSubjectRepository;
use App\Infrastructure\Persistence\Admissions\EloquentAdmissionApplicationRepository;
use App\Infrastructure\Persistence\Attendance\EloquentAttendancePolicyRepository;
use App\Infrastructure\Persistence\Attendance\EloquentAttendanceRecordRepository;
use App\Infrastructure\Persistence\Attendance\EloquentAttendanceSessionRepository;
use App\Infrastructure\Persistence\Finance\EloquentChartOfAccountRepository;
use App\Infrastructure\Persistence\Finance\EloquentFeeInvoiceRepository;
use App\Infrastructure\Persistence\Finance\EloquentFeePaymentRepository;
use App\Infrastructure\Persistence\Finance\EloquentFeeStructureRepository;
use App\Infrastructure\Persistence\HR\EloquentDepartmentRepository;
use App\Infrastructure\Persistence\HR\EloquentDesignationRepository;
use App\Infrastructure\Persistence\HR\EloquentEmployeeRepository;
use App\Infrastructure\Persistence\HR\EloquentLeaveApplicationRepository;
use App\Infrastructure\Persistence\Identity\EloquentPermissionRepository;
use App\Infrastructure\Persistence\Identity\EloquentRoleRepository;
use App\Infrastructure\Persistence\Identity\EloquentUserRepository;
use App\Infrastructure\Persistence\Payroll\EloquentEmployeeSalaryStructureRepository;
use App\Infrastructure\Persistence\Payroll\EloquentPayrollRunRepository;
use App\Infrastructure\Persistence\Payroll\EloquentPayslipRepository;
use App\Infrastructure\Persistence\Payroll\EloquentSalaryComponentRepository;
use App\Infrastructure\Persistence\Students\EloquentStudentRepository;
use App\Infrastructure\Persistence\Tenancy\EloquentTenantRepository;
use Illuminate\Support\ServiceProvider;

class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserRepository::class, EloquentUserRepository::class);
        $this->app->bind(RoleRepository::class, EloquentRoleRepository::class);
        $this->app->bind(PermissionRepository::class, EloquentPermissionRepository::class);
        $this->app->bind(TenantRepository::class, EloquentTenantRepository::class);
        $this->app->bind(AdmissionApplicationRepository::class, EloquentAdmissionApplicationRepository::class);
        $this->app->bind(StudentRepository::class, EloquentStudentRepository::class);
        $this->app->bind(AcademicYearRepository::class, EloquentAcademicYearRepository::class);
        $this->app->bind(AcademicTermRepository::class, EloquentAcademicTermRepository::class);
        $this->app->bind(AcademicClassRepository::class, EloquentAcademicClassRepository::class);
        $this->app->bind(SubjectRepository::class, EloquentSubjectRepository::class);
        $this->app->bind(AttendanceSessionRepository::class, EloquentAttendanceSessionRepository::class);
        $this->app->bind(AttendanceRecordRepository::class, EloquentAttendanceRecordRepository::class);
        $this->app->bind(AttendancePolicyRepository::class, EloquentAttendancePolicyRepository::class);
        $this->app->bind(FeeInvoiceRepository::class, EloquentFeeInvoiceRepository::class);
        $this->app->bind(FeePaymentRepository::class, EloquentFeePaymentRepository::class);
        $this->app->bind(FeeStructureRepository::class, EloquentFeeStructureRepository::class);
        $this->app->bind(ChartOfAccountRepository::class, EloquentChartOfAccountRepository::class);

        // HR Repository bindings
        $this->app->bind(EmployeeRepository::class, EloquentEmployeeRepository::class);
        $this->app->bind(DepartmentRepository::class, EloquentDepartmentRepository::class);
        $this->app->bind(DesignationRepository::class, EloquentDesignationRepository::class);
        $this->app->bind(LeaveApplicationRepository::class, EloquentLeaveApplicationRepository::class);

        // Payroll Repository bindings
        $this->app->bind(SalaryComponentRepository::class, EloquentSalaryComponentRepository::class);
        $this->app->bind(EmployeeSalaryStructureRepository::class, EloquentEmployeeSalaryStructureRepository::class);
        $this->app->bind(PayrollRunRepository::class, EloquentPayrollRunRepository::class);
        $this->app->bind(PayslipRepository::class, EloquentPayslipRepository::class);

        // Bind command/query handlers
        $this->app->bind(CommandHandler::class.'_'.CreateUserCommand::class, UserCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.AssignRoleCommand::class, UserCommandHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetUserQuery::class, UserQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.FindUserByEmailQuery::class, UserQueryHandler::class);

        $this->app->bind(CommandHandler::class.'_'.CreateTenantCommand::class, TenantCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.ActivateTenantCommand::class, TenantCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.SuspendTenantCommand::class, TenantCommandHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetTenantQuery::class, TenantQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.FindTenantByDomainQuery::class, TenantQueryHandler::class);

        $this->app->bind(CommandHandler::class.'_'.SubmitAdmissionApplicationCommand::class, AdmissionApplicationCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.ApproveAdmissionApplicationCommand::class, AdmissionApplicationCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.RejectAdmissionApplicationCommand::class, AdmissionApplicationCommandHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetAdmissionApplicationQuery::class, AdmissionApplicationQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListAdmissionApplicationsQuery::class, AdmissionApplicationQueryHandler::class);

        $this->app->bind(CommandHandler::class.'_'.EnrollStudentCommand::class, StudentCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.PromoteStudentCommand::class, StudentCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.TransferStudentCommand::class, StudentCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.GraduateStudentCommand::class, StudentCommandHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetStudentQuery::class, StudentQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListStudentsQuery::class, StudentQueryHandler::class);

        $this->app->bind(CommandHandler::class.'_'.CreateAcademicYearCommand::class, AcademicsCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.ActivateAcademicYearCommand::class, AcademicsCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.CreateAcademicTermCommand::class, AcademicsCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.CreateAcademicClassCommand::class, AcademicsCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.CreateSubjectCommand::class, AcademicsCommandHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetAcademicYearQuery::class, AcademicsQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListAcademicYearsQuery::class, AcademicsQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListAcademicTermsQuery::class, AcademicsQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListAcademicClassesQuery::class, AcademicsQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListSubjectsQuery::class, AcademicsQueryHandler::class);

        $this->app->bind(CommandHandler::class.'_'.ScheduleAttendanceSessionCommand::class, AttendanceCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.StartAttendanceSessionCommand::class, AttendanceCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.CompleteAttendanceSessionCommand::class, AttendanceCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.CancelAttendanceSessionCommand::class, AttendanceCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.MarkAttendanceCommand::class, AttendanceCommandHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetAttendanceSessionQuery::class, AttendanceQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListAttendanceSessionsQuery::class, AttendanceQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetStudentAttendanceQuery::class, AttendanceQueryHandler::class);

        $this->app->bind(CommandHandler::class.'_'.CreateFeeInvoiceCommand::class, FinanceCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.ApplyFeePaymentCommand::class, FinanceCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.CreateFeeStructureCommand::class, FinanceCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.CreateChartOfAccountCommand::class, FinanceCommandHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetFeeInvoiceQuery::class, FinanceQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListFeeInvoicesQuery::class, FinanceQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListFeePaymentsQuery::class, FinanceQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListFeeStructuresQuery::class, FinanceQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListChartOfAccountsQuery::class, FinanceQueryHandler::class);

        // HR Command/Query Handler bindings
        $this->app->bind(CommandHandler::class.'_'.CreateEmployeeCommand::class, CreateEmployeeHandler::class);
        $this->app->bind(CommandHandler::class.'_'.UpdateEmployeeCommand::class, UpdateEmployeeHandler::class);
        $this->app->bind(CommandHandler::class.'_'.TerminateEmployeeCommand::class, TerminateEmployeeHandler::class);
        $this->app->bind(CommandHandler::class.'_'.PromoteEmployeeCommand::class, PromoteEmployeeHandler::class);
        $this->app->bind(CommandHandler::class.'_'.CreateDepartmentCommand::class, CreateDepartmentHandler::class);
        $this->app->bind(CommandHandler::class.'_'.UpdateDepartmentCommand::class, UpdateDepartmentHandler::class);
        $this->app->bind(CommandHandler::class.'_'.CreateDesignationCommand::class, CreateDesignationHandler::class);
        $this->app->bind(CommandHandler::class.'_'.UpdateDesignationCommand::class, UpdateDesignationHandler::class);
        $this->app->bind(CommandHandler::class.'_'.CreateLeaveApplicationCommand::class, CreateLeaveApplicationHandler::class);
        $this->app->bind(CommandHandler::class.'_'.ApproveLeaveApplicationCommand::class, ApproveLeaveApplicationHandler::class);
        $this->app->bind(CommandHandler::class.'_'.RejectLeaveApplicationCommand::class, RejectLeaveApplicationHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetEmployeeQuery::class, GetEmployeeHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListEmployeesQuery::class, ListEmployeesHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetDepartmentQuery::class, GetDepartmentHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListDepartmentsQuery::class, ListDepartmentsHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetDesignationQuery::class, GetDesignationHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListDesignationsQuery::class, ListDesignationsHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetLeaveApplicationQuery::class, GetLeaveApplicationHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListLeaveApplicationsQuery::class, ListLeaveApplicationsHandler::class);

        // Payroll Command/Query Handler bindings
        $this->app->bind(CommandHandler::class.'_'.CreateSalaryComponentCommand::class, CreateSalaryComponentHandler::class);
        $this->app->bind(CommandHandler::class.'_'.UpdateSalaryComponentCommand::class, UpdateSalaryComponentHandler::class);
        $this->app->bind(CommandHandler::class.'_'.CreateEmployeeSalaryStructureCommand::class, CreateEmployeeSalaryStructureHandler::class);
        $this->app->bind(CommandHandler::class.'_'.UpdateEmployeeSalaryStructureCommand::class, UpdateEmployeeSalaryStructureHandler::class);
        $this->app->bind(CommandHandler::class.'_'.CreatePayrollRunCommand::class, CreatePayrollRunHandler::class);
        $this->app->bind(CommandHandler::class.'_'.ProcessPayrollRunCommand::class, ProcessPayrollRunHandler::class);
        $this->app->bind(CommandHandler::class.'_'.ApprovePayslipCommand::class, ApprovePayslipHandler::class);
        $this->app->bind(CommandHandler::class.'_'.MarkPayslipPaidCommand::class, MarkPayslipPaidHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetSalaryComponentQuery::class, GetSalaryComponentHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListSalaryComponentsQuery::class, ListSalaryComponentsHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetEmployeeSalaryStructureQuery::class, GetEmployeeSalaryStructureHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListEmployeeSalaryStructuresQuery::class, ListEmployeeSalaryStructuresHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetPayrollRunQuery::class, GetPayrollRunHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListPayrollRunsQuery::class, ListPayrollRunsHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetPayslipQuery::class, GetPayslipHandler::class);
        $this->app->bind(QueryHandler::class.'_'.ListPayslipsQuery::class, ListPayslipsHandler::class);

        $this->app->singleton(CommandBus::class);
        $this->app->singleton(QueryBus::class);
    }

    public function boot(): void
    {
        //
    }
}
