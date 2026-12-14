<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\Commands\UpdateEmployeeCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\HR\Repositories\EmployeeRepository;
use App\Domain\HR\ValueObjects\EmployeeId;
use Illuminate\Support\Carbon;

final class UpdateEmployeeHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly EmployeeRepository $employeeRepository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof UpdateEmployeeCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $employee = $this->employeeRepository->findByIdOrFail(new EmployeeId($command->employeeId));

        if ($command->tenantId !== $employee->tenant_id) {
            throw new \InvalidArgumentException('Employee does not belong to this tenant');
        }

        $employee->updateProfile([
            'first_name' => $command->firstName,
            'last_name' => $command->lastName,
            'email' => $command->email,
            'phone' => $command->phone,
            'date_of_birth' => $command->dateOfBirth ? Carbon::parse($command->dateOfBirth) : null,
            'gender' => $command->gender,
            'marital_status' => $command->maritalStatus,
            'blood_group' => $command->bloodGroup,
            'department_id' => $command->departmentId,
            'designation_id' => $command->designationId,
            'reporting_manager_id' => $command->reportingManagerId,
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
    }
}
