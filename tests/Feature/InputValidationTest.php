<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\School;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class InputValidationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Validation Tenant',
            'slug' => 'validation-tenant',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'slug' => 'validation-greenwood',
            'tenant_id' => $this->tenant->id,
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->owner = User::forceCreate([
            'name' => 'Olivia Owner',
            'email' => 'owner@example.test',
            'password' => 'password',
            'role' => 'school_owner',
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->owner->id,
            'role' => 'school_owner',
            'status' => 'active',
        ]);
    }

    public function test_student_index_rejects_invalid_branch_id_type(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/students', ['branch_id' => 'not-an-integer'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['branch_id']);
    }

    public function test_student_index_rejects_unknown_branch_id(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/students', ['branch_id' => 999999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['branch_id']);
    }

    public function test_student_index_rejects_oversized_search(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/students', ['search' => str_repeat('a', 256)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['search']);
    }

    public function test_student_index_rejects_invalid_per_page(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/students', ['per_page' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }

    public function test_admission_enquiry_store_rejects_invalid_status(): void
    {
        $this->actingAs($this->owner)
            ->postJson('/api/v1/schools/'.$this->school->id.'/admission-enquiries', [
                'name' => 'Test Enquiry',
                'status' => 'invalid-status',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_admission_enquiry_store_rejects_missing_required_name(): void
    {
        $this->actingAs($this->owner)
            ->postJson('/api/v1/schools/'.$this->school->id.'/admission-enquiries', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_admission_enquiry_store_rejects_oversized_notes(): void
    {
        $this->actingAs($this->owner)
            ->postJson('/api/v1/schools/'.$this->school->id.'/admission-enquiries', [
                'name' => 'Test Enquiry',
                'notes' => str_repeat('a', 2001),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['notes']);
    }

    public function test_attendance_index_rejects_invalid_workflow_status(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/attendance', ['workflow_status' => 'invalid-status'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['workflow_status']);
    }

    public function test_attendance_index_rejects_date_to_before_date_from(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/attendance', [
                'date_from' => '2026-01-10',
                'date_to' => '2026-01-01',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_to']);
    }

    public function test_attendance_index_rejects_invalid_period(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/attendance', ['period' => 'invalid-period'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['period']);
    }

    public function test_payment_index_rejects_invalid_student_id_type(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/payments', ['student_id' => 'not-an-integer'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['student_id']);
    }

    public function test_payment_index_rejects_unknown_student_id(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/payments', ['student_id' => 999999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['student_id']);
    }

    public function test_finance_index_rejects_invalid_date_range(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/finance/fee-invoices', [
                'date_from' => '2026-01-10',
                'date_to' => '2026-01-01',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_to']);
    }

    public function test_finance_index_rejects_unknown_student_id(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/finance/fee-invoices', ['student_id' => 999999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['student_id']);
    }

    public function test_admission_index_rejects_unknown_branch_id(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/schools/'.$this->school->id.'/admission-applications', ['branch_id' => 999999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['branch_id']);
    }

    public function test_school_registration_rejects_invalid_file_type(): void
    {
        SubscriptionPlan::forceCreate([
            'code' => 'basic',
            'name' => 'Starter Plan',
            'monthly_price' => 49900,
            'annual_price' => 499000,
            'currency' => 'INR',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/platform/schools', [
            'name' => 'Bad File School',
            'owner_name' => 'Bad Owner',
            'owner_email' => 'bad@example.test',
            'documents' => [
                ['type' => 'registration', 'file' => UploadedFile::fake()->create('script.php', 10, 'application/x-php')],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors(['documents.0.file']);
    }

    public function test_school_registration_rejects_invalid_currency_size(): void
    {
        $this->postJson('/api/v1/platform/schools', [
            'name' => 'Bad Currency School',
            'owner_name' => 'Bad Owner',
            'owner_email' => 'bad@example.test',
            'currency' => 'INDIA',
            'documents' => [
                ['type' => 'registration', 'file' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors(['currency']);
    }

    public function test_login_rejects_missing_required_fields(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['login', 'password']);
    }

    public function test_login_rejects_invalid_email_format(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'login' => 'not-an-email',
            'password' => 'password',
        ])->assertUnprocessable()->assertJsonValidationErrors(['login']);
    }

    public function test_student_store_rejects_future_date_of_birth(): void
    {
        Branch::forceCreate([
            'school_id' => $this->school->id,
            'name' => 'Main Branch',
            'code' => 'MAIN',
        ]);

        $this->actingAs($this->owner)
            ->postJson('/api/v1/schools/'.$this->school->id.'/students', [
                'first_name' => 'John',
                'last_name' => 'Doe',
                'date_of_birth' => '2030-01-01',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_of_birth']);
    }

    public function test_student_store_rejects_oversized_first_name(): void
    {
        $this->actingAs($this->owner)
            ->postJson('/api/v1/schools/'.$this->school->id.'/students', [
                'first_name' => str_repeat('a', 101),
                'last_name' => 'Doe',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['first_name']);
    }
}
