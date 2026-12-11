<?php

namespace App\Models\Scopes;

use App\Models\School;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = app(TenantContext::class)->id();

        if (! $tenantId) {
            if ($model instanceof User) {
                $builder->whereNull($model->qualifyColumn('school_id'))
                    ->whereIn($model->qualifyColumn('role'), ['super_admin', 'vendor']);

                return;
            }

            if ($model instanceof School || in_array('school_id', $model->getFillable(), true) || in_array('tenant_id', $model->getFillable(), true)) {
                $builder->whereRaw('1 = 0');
            }

            return;
        }

        if ($model instanceof School) {
            $builder->where($model->qualifyColumn('tenant_id'), $tenantId);
        } elseif (in_array('school_id', $model->getFillable(), true)) {
            $builder->whereIn($model->qualifyColumn('school_id'), School::query()->where('tenant_id', $tenantId)->select('id'));
        } elseif (in_array('tenant_id', $model->getFillable(), true)) {
            $builder->where($model->qualifyColumn('tenant_id'), $tenantId);
        }
    }
}
