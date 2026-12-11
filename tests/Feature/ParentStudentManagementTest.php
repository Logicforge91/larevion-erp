<?php

namespace Tests\Feature;

use App\Models\FeeInvoice;
use App\Models\Guardian;
use App\Models\LeaveApplication;
use App\Models\ParentMeeting;
use App\Models\Payment;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\WorkspaceRecord;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ParentStudentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_can_switch_between_verified_children_without_access_to_an_unlinked_student(): void
    {
        ['tenant' => $tenant, 'school' => $school, 'parent' => $parent] = $this->workspace();
        $children = [
            'first' => $this->student($school, 'Child One', 'Class 5', 'A', 'STU-501'),
            'second' => $this->student($school, 'Child Two', 'Class 8', 'B', 'STU-801'),
            'unlinked' => $this->student($school, 'Other Child', 'Class 7', 'C', 'STU-701'),
        ];
        $guardian = Guardian::query()->create([
            'school_id' => $school->id,
            'user_id' => $parent->id,
            'name' => $parent->name,
            'email' => $parent->email,
        ]);
        foreach ([$children['first'], $children['second']] as $child) {
            StudentGuardian::query()->create([
                'school_id' => $school->id,
                'student_id' => $child->id,
                'guardian_id' => $guardian->id,
                'relationship' => 'Parent',
                'authorized_for_portal' => true,
            ]);
        }
        StudentGuardian::query()->create([
            'school_id' => $school->id,
            'student_id' => $children['unlinked']->id,
            'guardian_id' => $guardian->id,
            'relationship' => 'Parent',
            'authorized_for_portal' => false,
        ]);
        app(TenantContext::class)->set($tenant);

        $students = $this->actingAs($parent)->getJson('/api/v1/students')->assertOk();

        $this->assertSame(
            [$children['first']->id, $children['second']->id],
            collect($students->json())->pluck('id')->sort()->values()->all(),
        );
        $this->actingAs($parent)->getJson('/api/v1/students/'.$children['second']->id)->assertOk();
        $this->actingAs($parent)->getJson('/api/v1/students/'.$children['unlinked']->id)->assertForbidden();

        $this->actingAs($parent)
            ->get(route('parent.portal', ['student_id' => $children['second']->id]))
            ->assertOk()
            ->assertSee('Child Two')
            ->assertSee('Class 8')
            ->assertSee('screen=fees', false)
            ->assertSee('screen=communication', false)
            ->assertSee('student_id='.$children['second']->id, false);
        $this->actingAs($parent)
            ->get(route('parent.portal', ['student_id' => $children['unlinked']->id]))
            ->assertNotFound();
    }

    public function test_parent_finance_leave_and_meeting_reads_are_limited_to_verified_children(): void
    {
        ['tenant' => $tenant, 'school' => $school, 'parent' => $parent] = $this->workspace();
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher']);
        $children = [
            'linked' => $this->student($school, 'Linked Child', 'Class 5', 'A', 'STU-502'),
            'other' => $this->student($school, 'Other Child', 'Class 8', 'B', 'STU-802'),
        ];
        $guardian = Guardian::query()->create([
            'school_id' => $school->id,
            'user_id' => $parent->id,
            'name' => $parent->name,
            'email' => $parent->email,
        ]);
        StudentGuardian::query()->create([
            'school_id' => $school->id,
            'student_id' => $children['linked']->id,
            'guardian_id' => $guardian->id,
            'relationship' => 'Parent',
            'authorized_for_portal' => true,
        ]);
        StudentGuardian::query()->create([
            'school_id' => $school->id,
            'student_id' => $children['other']->id,
            'guardian_id' => $guardian->id,
            'relationship' => 'Parent',
            'authorized_for_portal' => false,
        ]);
        $linkedInvoice = $this->invoice($school, $children['linked'], 'INV-LINKED');
        $otherInvoice = $this->invoice($school, $children['other'], 'INV-OTHER');
        Payment::query()->create([
            'school_id' => $school->id,
            'student_id' => $children['linked']->id,
            'fee_invoice_id' => $linkedInvoice->id,
            'payment_number' => 'PAY-LINKED',
            'idempotency_key' => 'IDEMP-LINKED',
            'provider' => 'manual',
            'payment_method' => 'offline',
            'currency' => 'INR',
            'amount_minor' => 5000,
            'status' => 'completed',
        ]);
        $otherPayment = Payment::query()->create([
            'school_id' => $school->id,
            'student_id' => $children['other']->id,
            'fee_invoice_id' => $otherInvoice->id,
            'payment_number' => 'PAY-OTHER',
            'idempotency_key' => 'IDEMP-OTHER',
            'provider' => 'manual',
            'payment_method' => 'offline',
            'currency' => 'INR',
            'amount_minor' => 5000,
            'status' => 'completed',
        ]);
        LeaveApplication::query()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'student_id' => $children['linked']->id,
            'starts_on' => '2027-01-10',
            'ends_on' => '2027-01-11',
            'leave_type' => 'medical',
            'reason' => 'Linked child leave',
            'status' => 'pending',
        ]);
        LeaveApplication::query()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'student_id' => $children['other']->id,
            'starts_on' => '2027-01-12',
            'ends_on' => '2027-01-13',
            'leave_type' => 'personal',
            'reason' => 'Other child leave',
            'status' => 'pending',
        ]);
        $linkedMeeting = ParentMeeting::query()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'student_id' => $children['linked']->id,
            'parent_id' => $parent->id,
            'teacher_id' => $teacher->id,
            'scheduled_at' => now()->addDay(),
            'status' => 'confirmed',
            'purpose' => 'Academic progress',
        ]);
        ParentMeeting::query()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'student_id' => $children['other']->id,
            'parent_id' => $parent->id,
            'teacher_id' => $teacher->id,
            'scheduled_at' => now()->addDays(2),
            'status' => 'confirmed',
            'purpose' => 'Private meeting',
        ]);
        app(TenantContext::class)->set($tenant);

        WorkspaceRecord::query()->create([
            'school_id' => $school->id,
            'created_by' => $parent->id,
            'module' => 'communication',
            'screen' => 'announcements',
            'name' => 'School holiday notice',
            'detail' => 'The school will be closed on Friday.',
            'effective_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        $this->actingAs($parent)
            ->getJson('/api/v1/schools/'.$school->id.'/fee-invoices')
            ->assertOk()
            ->assertSee('INV-LINKED')
            ->assertDontSee('INV-OTHER');
        $this->actingAs($parent)
            ->getJson('/api/v1/schools/'.$school->id.'/students/'.$children['linked']->id.'/fees')
            ->assertOk()
            ->assertSee('INV-LINKED');
        $this->actingAs($parent)
            ->getJson('/api/v1/schools/'.$school->id.'/students/'.$children['other']->id.'/fees')
            ->assertNotFound();
        $this->actingAs($parent)
            ->getJson('/api/v1/schools/'.$school->id.'/payments')
            ->assertOk()
            ->assertSee('PAY-LINKED')
            ->assertDontSee('PAY-OTHER');
        $this->actingAs($parent)
            ->getJson('/api/v1/schools/'.$school->id.'/payments/'.$otherPayment->id)
            ->assertForbidden();
        $this->actingAs($parent)
            ->getJson('/api/v1/attendance/leaves')
            ->assertOk()
            ->assertSee('Linked child leave')
            ->assertDontSee('Other child leave');
        $this->actingAs($parent)
            ->getJson('/api/v1/parent-meetings')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $linkedMeeting->id)
            ->assertDontSee('Private meeting');
        $this->actingAs($parent)
            ->get(route('parent.screen', ['screen' => 'communication', 'student_id' => $children['linked']->id]))
            ->assertOk()
            ->assertSee('School holiday notice')
            ->assertSee('The school will be closed on Friday.');
    }

    /**
     * @return array{tenant: Tenant, school: School, parent: User}
     */
    private function workspace(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Parent management tenant',
            'slug' => 'parent-management-'.Str::lower(Str::random(8)),
            'status' => 'active',
        ]);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $plan = SubscriptionPlan::query()->where('code', 'starter')->firstOrFail();
        foreach (['students', 'finance', 'attendance'] as $feature) {
            $plan->features()->updateOrCreate(['feature' => $feature], ['enabled' => true]);
        }
        Subscription::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'subscription_plan_id' => $plan->id,
            'billing_interval' => 'monthly',
            'status' => 'active',
            'starts_at' => now(),
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => 'parent']);
        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $parent->id,
            'role' => 'parent',
            'status' => 'active',
        ]);

        return compact('tenant', 'school', 'parent');
    }

    private function student(School $school, string $name, string $class, string $section, string $admissionNumber): Student
    {
        return Student::query()->create([
            'school_id' => $school->id,
            'admission_number' => $admissionNumber,
            'first_name' => $name,
            'last_name' => 'Student',
            'class_name' => $class,
            'section' => $section,
            'status' => 'active',
        ]);
    }

    private function invoice(School $school, Student $student, string $invoiceNumber): FeeInvoice
    {
        return FeeInvoice::query()->create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'invoice_number' => $invoiceNumber,
            'due_date' => '2027-01-15',
            'subtotal' => '100.00',
            'discount' => '0.00',
            'total' => '100.00',
            'amount_paid' => '0.00',
            'currency' => 'INR',
            'status' => 'issued',
            'items' => [['name' => 'Tuition', 'amount' => '100.00']],
        ]);
    }
}
