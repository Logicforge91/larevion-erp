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
use App\Application\Identity\Commands\AssignRoleCommand;
use App\Application\Identity\Commands\CreateUserCommand;
use App\Application\Identity\Queries\FindUserByEmailQuery;
use App\Application\Identity\Queries\GetUserQuery;
use App\Application\Identity\Services\UserCommandHandler;
use App\Application\Identity\Services\UserQueryHandler;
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
use App\Domain\Identity\Repositories\PermissionRepository;
use App\Domain\Identity\Repositories\RoleRepository;
use App\Domain\Identity\Repositories\UserRepository;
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
use App\Infrastructure\Persistence\Identity\EloquentPermissionRepository;
use App\Infrastructure\Persistence\Identity\EloquentRoleRepository;
use App\Infrastructure\Persistence\Identity\EloquentUserRepository;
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

        $this->app->singleton(CommandBus::class);
        $this->app->singleton(QueryBus::class);
    }

    public function boot(): void
    {
        //
    }
}
