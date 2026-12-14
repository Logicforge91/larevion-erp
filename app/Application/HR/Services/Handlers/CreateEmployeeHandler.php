<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\Commands\CreateEmployeeCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\HR\Employee;
use App\Domain\HR\Events\EmployeeHired;
use App\Domain\HR\Repositories\EmployeeRepository;
use App\Domain\HR\ValueObjects\EmploymentStatus;
use App\Domain\Shared\Kernel\DomainEventBus;
use Illuminate\Support\Carbon;

final class CreateEmployeeHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly EmployeeRepository $employeeRepository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CreateEmployeeCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $employee = Employee::create([
            'tenant_id' => $command->tenantId,
            'user_id' => $command->userId,
            'employee_number' => $command->employeeNumber,
            'first_name' => $command->firstName,
            'last_name' => $command->lastName,
            'email' => $command->email,
            'phone' => $command->phone,
            'date_of_birth' => Carbon::parse($command->dateOfBirth),
            'gender' => $command->gender,
            'marital_status' => $command->maritalStatus,
            'blood_group' => $command->bloodGroup,
            'department_id' => $command->departmentId,
            'designation_id' => $command->designationId,
            'reporting_manager_id' => $command->reportingManagerId,
            'joining_date' => Carbon::parse($command->joiningDate),
            'status' => new EmploymentStatus(EmploymentStatus::ACTIVE),
            'basic_salary' => $command->basicSalary,
            'bank_account_number' => $command->bankAccountNumber,
            'bank_ifsc' => $command->bankIfsc,
            'pan_number' => $command->panNumber,
            'aadhaar_number' => $command->aadhaarNumber,
            'uan_number' => $command->uanNumber,
            'address' => $command->address,
            'documents' => $command->documents,
        ]);

        $this->employeeRepository->save($employee);

        $this->eventBus->dispatch(new EmployeeHired(
            employeeId: $employee->id->value,
            tenantId: $employee->tenant_id,
            employeeNumber: $employee->employee_number,
            firstName: $employee->first_name,
            lastName: $employee->lastName,
            email: $employee->email,
        ));
    }
}
