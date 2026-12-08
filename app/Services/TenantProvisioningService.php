<?php

namespace App\Services;

use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantProvisioningService
{
    public function register(array $attributes, User $owner): Tenant
    {
        return DB::transaction(function () use ($attributes, $owner): Tenant {
            $baseSlug = Str::slug($attributes['slug'] ?? $attributes['name']);
            $slug = $baseSlug;
            for ($suffix = 2; Tenant::query()->where('slug', $slug)->exists(); $suffix++) {
                $slug = $baseSlug.'-'.$suffix;
            }

            $tenant = Tenant::query()->create([
                'name' => $attributes['name'],
                'slug' => $slug,
                'status' => 'active',
                'limits' => $attributes['limits'] ?? [],
            ]);
            $tenant->domains()->create([
                'domain' => $slug.'.'.parse_url(config('app.url'), PHP_URL_HOST),
                'is_primary' => true,
            ]);
            TenantMembership::query()->create([
                'tenant_id' => $tenant->getKey(),
                'user_id' => $owner->getKey(),
                'role' => 'owner',
                'status' => 'active',
            ]);
            School::query()->create([
                'tenant_id' => $tenant->getKey(),
                'name' => $attributes['name'],
                'slug' => $slug,
                'status' => 'active',
            ]);

            return $tenant;
        });
    }
}
