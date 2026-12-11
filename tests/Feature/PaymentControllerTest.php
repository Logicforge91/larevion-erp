<?php

namespace Tests\Feature;

use App\Models\FeeInvoice;
use App\Models\Guardian;
use App\Models\PaymentGatewayAccount;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Notifications\FeePaymentReceivedNotification;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_verified_parent_can_complete_an_online_fee_payment_and_receive_a_notification(): void
    {
        $workspace = $this->workspace();
        Notification::fake();

        $initiation = $this->actingAs($workspace['parent'])->postJson($this->paymentsUrl($workspace['school'], 'initiate'), [
            'student_id' => $workspace['student']->getKey(),
            'fee_invoice_id' => $workspace['invoice']->getKey(),
            'payment_gateway_account_id' => $workspace['account']->getKey(),
            'amount' => '100.00',
            'currency' => 'INR',
            'idempotency_key' => 'parent-payment-1',
        ])->assertCreated();
        $paymentId = $initiation->json('data.id');
        $providerOrderId = $initiation->json('data.provider_order_id');

        $signature = hash_hmac('sha256', $providerOrderId.'|provider-payment-1|10000|INR', 'payment-secret');
        $this->actingAs($workspace['parent'])->postJson($this->paymentsUrl($workspace['school'], 'verify'), [
            'payment_id' => $paymentId,
            'provider_order_id' => $providerOrderId,
            'provider_payment_id' => 'provider-payment-1',
            'amount' => '100.00',
            'currency' => 'INR',
            'signature' => $signature,
        ])->assertOk()->assertJsonPath('data.status', 'succeeded');

        $this->assertDatabaseHas('payments', ['id' => $paymentId, 'status' => 'succeeded']);
        $this->assertDatabaseHas('fee_invoices', ['id' => $workspace['invoice']->getKey(), 'amount_paid' => '100.00', 'status' => 'paid']);
        $this->assertDatabaseHas('payment_receipts', ['payment_id' => $paymentId, 'amount_minor' => 10000]);
        Notification::assertSentTo($workspace['parent'], FeePaymentReceivedNotification::class);
    }

    public function test_parent_cannot_initiate_payment_for_an_unverified_guardian_relationship(): void
    {
        $workspace = $this->workspace(false);

        $this->actingAs($workspace['parent'])->postJson($this->paymentsUrl($workspace['school'], 'initiate'), [
            'student_id' => $workspace['student']->getKey(),
            'fee_invoice_id' => $workspace['invoice']->getKey(),
            'payment_gateway_account_id' => $workspace['account']->getKey(),
            'amount' => '100.00',
            'currency' => 'INR',
            'idempotency_key' => 'unverified-parent-payment',
        ])->assertNotFound();

        $this->assertDatabaseCount('payments', 0);
    }

    private function paymentsUrl(School $school, string $action): string
    {
        return '/api/v1/schools/'.$school->getKey().'/payments/'.$action;
    }

    /**
     * @return array{tenant: Tenant, school: School, parent: User, student: Student, invoice: FeeInvoice, account: PaymentGatewayAccount}
     */
    private function workspace(bool $authorized = true): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Fee payment tenant '.Str::random(5),
            'slug' => 'fee-payment-'.Str::lower(Str::random(10)),
            'status' => 'active',
        ]);
        app(TenantContext::class)->set($tenant);
        $school = School::factory()->create(['tenant_id' => $tenant->getKey(), 'currency' => 'INR']);
        $plan = SubscriptionPlan::query()->where('code', 'starter')->firstOrFail();
        $plan->features()->updateOrCreate(['feature' => 'finance'], ['enabled' => true]);
        Subscription::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->getKey(),
            'school_id' => $school->getKey(),
            'subscription_plan_id' => $plan->getKey(),
            'billing_interval' => 'monthly',
            'status' => 'active',
            'starts_at' => now(),
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        $parent = User::factory()->create(['school_id' => $school->getKey(), 'role' => 'parent']);
        TenantMembership::query()->create([
            'tenant_id' => $tenant->getKey(),
            'user_id' => $parent->getKey(),
            'role' => 'parent',
            'status' => 'active',
        ]);
        $student = Student::query()->create([
            'school_id' => $school->getKey(),
            'admission_number' => 'STU-'.Str::upper(Str::random(8)),
            'first_name' => 'Fee',
            'last_name' => 'Student',
            'status' => 'active',
        ]);
        $guardian = Guardian::query()->create([
            'school_id' => $school->getKey(),
            'user_id' => $parent->getKey(),
            'name' => $parent->name,
            'email' => $parent->email,
        ]);
        StudentGuardian::query()->create([
            'school_id' => $school->getKey(),
            'student_id' => $student->getKey(),
            'guardian_id' => $guardian->getKey(),
            'relationship' => 'Parent',
            'authorized_for_portal' => $authorized,
            'receives_financial_notices' => true,
        ]);
        $invoice = FeeInvoice::query()->create([
            'school_id' => $school->getKey(),
            'student_id' => $student->getKey(),
            'invoice_number' => 'INV-'.Str::upper(Str::random(8)),
            'due_date' => today()->addDays(10),
            'subtotal' => '100.00',
            'discount' => '0.00',
            'total' => '100.00',
            'amount_paid' => '0.00',
            'currency' => 'INR',
            'status' => 'issued',
        ]);
        $account = PaymentGatewayAccount::query()->create([
            'school_id' => $school->getKey(),
            'account_key' => 'mockpay-primary',
            'provider' => 'mockpay',
            'display_name' => 'MockPay',
            'mode' => 'test',
            'webhook_secret' => 'payment-secret',
            'is_active' => true,
        ]);

        return compact('tenant', 'school', 'parent', 'student', 'invoice', 'account');
    }
}
