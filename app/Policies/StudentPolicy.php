<?php

namespace App\Policies;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\PermissionService;

class StudentPolicy
{
    public function __construct(private readonly PermissionService $permissions) {}

    public function viewAny(User $user, School $school): bool
    {
        return $this->permissions->allowsForAction($user, __CLASS__.'::viewAny / students view');
    }

    public function view(User $user, Student $student): bool
    {
        return $this->permissions->allowsResourceForAction($user, __CLASS__.'::view / students view', $student, 'branch');
    }

    public function create(User $user, Student $student): bool
    {
        return $this->permissions->allowsResourceForAction($user, __CLASS__.'::create / students create', $student, 'branch');
    }

    public function update(User $user, Student $student): bool
    {
        return $this->permissions->allowsResourceForAction($user, __CLASS__.'::update / students update', $student, 'branch');
    }

    public function archive(User $user, Student $student): bool
    {
        return $this->permissions->allowsResourceForAction($user, __CLASS__.'::archive / students archive', $student, 'branch');
    }

    public function viewMedical(User $user, Student $student): bool
    {
        return $this->permissions->allowsResourceForAction($user, __CLASS__.'::viewMedical / students medical view', $student, 'branch');
    }

    public function manageMedical(User $user, Student $student): bool
    {
        return $this->permissions->allowsResourceForAction($user, __CLASS__.'::manageMedical / students medical manage', $student, 'branch');
    }
}
