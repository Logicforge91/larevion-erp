<?php

namespace App\Concerns;

use App\Models\School;

trait AssertsSchoolTenancy
{
    protected function assertSchool(School $school, object $model): void
    {
        abort_unless((int) $model->school_id === (int) $school->getKey(), 404);
    }
}
