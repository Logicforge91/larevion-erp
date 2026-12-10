<?php

namespace Tests\Feature;

use App\Models\FeeInvoice;
use App\Models\Payment;
use App\Models\PaymentGatewayAccount;
use App\Models\School;
use App\Models\Student;
use App\Models\Tenant;
use App\Services\PaymentManagementService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FinancePaymentConsistencyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_duplicate_webhook_callbacks_update_the_payment_ledger_and_invoice_once(): void
    {
        $workspace = $this->createPaymentWorkspace();
        $payment = $workspace['payment'];
        $payload = $this->successfulWebhookPayload($payment, 'event-payment-1');

        $this->postWebhook($payload, $workspace['account']->webhook_secret);
        $this->postWebhook($payload, $workspace['account']->webhook_secret);

        $duplicateEventPayload = $this->successfulWebhookPayload($payment, 'event-payment-2');
        $this->postWebhook($duplicateEventPayload, $workspace['account']->webhook_secret);

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('payment_transactions', 1);
        $this->assertDatabaseCount('payment_allocations', 1);
        $this->assertDatabaseCount('payment_receipts', 1);
        $this->assertDatabaseCount('fee_transactions', 1);
        $this->assertDatabaseCount('payment_webhook_events', 2);
        $this->assertDatabaseHas('payments', [
            'id' => $payment->getKey(),
            'status' => 'succeeded',
            'provider_payment_id' => 'provider-payment-1',
        ]);
        $this->assertDatabaseHas('fee_invoices', [
            'id' => $workspace['invoice']->getKey(),
            'amount_paid' => '100.00',
            'status' => 'paid',
        ]);
    }

    public function test_an_approved_online_refund_does_not_count_its_request_twice(): void
    {
        $workspace = $this->createPaymentWorkspace();
        $payment = $workspace['payment'];
        $this->postWebhook($this->successfulWebhookPayload($payment, 'event-refund-payment'), $workspace['account']->webhook_secret);

        $payments = app(PaymentManagementService::class);
        $request = $payments->requestRefund($workspace['school'], [
            'payment_id' => $payment->getKey(),
            'amount' => '100.00',
            'reason' => 'Parent overpayment',
        ]);
        $refund = $payments->approveRefund($workspace['school'], $request->getKey());
        $this->assertSame('pending', $refund->status);

        $refund = $payments->processRefund($workspace['school'], $refund->getKey());

        $this->assertSame('succeeded', $refund->status);
        $this->assertDatabaseCount('payment_transactions', 2);
        $this->assertDatabaseHas('payments', [
            'id' => $payment->getKey(),
            'status' => 'refunded',
        ]);
        $this->assertDatabaseHas('fee_invoices', [
            'id' => $workspace['invoice']->getKey(),
            'amount_paid' => '0.00',
            'status' => 'issued',
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function postWebhook(array $payload, string $secret): void
    {
        $rawPayload = json_encode($payload, JSON_THROW_ON_ERROR);

        $this->withHeader('X-Payment-Signature', hash_hmac('sha256', $rawPayload, $secret))
            ->postJson('/api/v1/payments/webhooks/mockpay', $payload)
            ->assertOk()
            ->assertJsonPath('data.status', 'processed');
    }

    /**
     * @return array<string, mixed>
     */
    private function successfulWebhookPayload(Payment $payment, string $eventId): array
    {
        return [
            'id' => $eventId,
            'type' => 'payment.succeeded',
            'school_id' => $payment->school_id,
            'data' => [
                'provider_order_id' => $payment->provider_order_id,
                'provider_payment_id' => 'provider-payment-1',
                'amount_minor' => 10000,
                'currency' => 'INR',
                'transaction_reference' => 'bank-reference-1',
            ],
        ];
    }

    /**
     * @return array{school: School, student: Student, invoice: FeeInvoice, account: PaymentGatewayAccount, payment: Payment}
     */
    private function createPaymentWorkspace(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Finance test tenant '.Str::random(5),
            'slug' => 'finance-test-'.Str::lower(Str::random(10)),
            'status' => 'active',
        ]);
        app(TenantContext::class)->set($tenant);
        $school = School::factory()->create(['tenant_id' => $tenant->getKey()]);
        $student = Student::query()->create([
            'school_id' => $school->getKey(),
            'admission_number' => 'STU-'.Str::upper(Str::random(8)),
            'first_name' => 'Finance',
            'last_name' => 'Student',
            'status' => 'active',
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
            'webhook_secret' => 'finance-webhook-secret',
            'is_active' => true,
        ]);
        $payment = app(PaymentManagementService::class)->initiate($school, [
            'fee_invoice_id' => $invoice->getKey(),
            'amount' => '100.00',
            'currency' => 'INR',
            'payment_gateway_account_id' => $account->getKey(),
            'idempotency_key' => 'payment-'.Str::lower(Str::random(16)),
        ]);

        return compact('school', 'student', 'invoice', 'account', 'payment');
    }
}
