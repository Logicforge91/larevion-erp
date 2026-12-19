<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\School;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantA;

    private Tenant $tenantB;

    private School $schoolA;

    private School $schoolB;

    private Student $studentA;

    private Student $studentB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::factory()->create();
        $this->tenantB = Tenant::factory()->create();
        $this->schoolA = School::factory()->create(['tenant_id' => $this->tenantA->id]);
        $this->schoolB = School::factory()->create(['tenant_id' => $this->tenantB->id]);
        $this->studentA = Student::factory()->create(['school_id' => $this->schoolA->id]);
        $this->studentB = Student::factory()->create(['school_id' => $this->schoolB->id]);
    }

    public function test_queries_without_tenant_context_return_no_students_or_schools(): void
    {
        app(TenantContext::class)->clear();

        $this->assertSame(0, Student::query()->count());
        $this->assertSame(0, School::query()->count());
    }

    public function test_student_queries_are_scoped_to_the_active_tenant(): void
    {
        app(TenantContext::class)->set($this->tenantA);

        $students = Student::query()->get();

        $this->assertCount(1, $students);
        $this->assertTrue($students->first()->is($this->studentA));
    }

    public function test_school_queries_are_scoped_to_the_active_tenant(): void
    {
        app(TenantContext::class)->set($this->tenantB);

        $schools = School::query()->get();

        $this->assertCount(1, $schools);
        $this->assertTrue($schools->first()->is($this->schoolB));
    }

    public function test_role_queries_include_legacy_roles_but_not_other_tenants(): void
    {
        $roleA = Role::factory()->create(['tenant_id' => $this->tenantA->id]);
        $roleB = Role::factory()->create(['tenant_id' => $this->tenantB->id]);
        $legacyRole = Role::factory()->create(['tenant_id' => null]);

        app(TenantContext::class)->set($this->tenantA);
        $visible = Role::query()->pluck('id')->all();

        $this->assertContains($roleA->id, $visible);
        $this->assertContains($legacyRole->id, $visible);
        $this->assertNotContains($roleB->id, $visible);
    }

    public function test_tenant_owned_records_cannot_be_created_or_reassigned_to_another_tenant(): void
    {
        app(TenantContext::class)->set($this->tenantA);

        $setting = TenantSetting::create([
            'tenant_id' => $this->tenantB->id,
            'key' => 'security.test',
            'value' => ['enabled' => true],
        ]);

        $this->assertSame($this->tenantA->id, $setting->tenant_id);

        $setting->update(['tenant_id' => $this->tenantB->id]);

        $this->assertSame($this->tenantA->id, $setting->fresh()->tenant_id);
        $this->assertTrue(TenantSetting::query()->whereKey($setting)->exists());

        app(TenantContext::class)->set($this->tenantB);

        $this->assertFalse(TenantSetting::query()->whereKey($setting)->exists());
    }
}
