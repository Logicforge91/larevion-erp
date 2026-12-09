<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\PaymentManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_offline_payment_is_idempotent_and_can_be_refunded(): void
    {
        $school = School::query()->create([
            'name' => 'Payments Academy',
            'slug' => 'payments-academy',
            'status' => 'active',
            'currency' => 'INR',
        ]);
        $actor = User::factory()->create([
            'school_id' => $school->id,
            'role' => 'school_admin',
            'is_active' => true,
        ]);
        $student = Student::query()->create([
            'school_id' => $school->id,
            'admission_number' => 'STU-2026-000001',
            'first_name' => 'Payment',
            'last_name' => 'Learner',
            'status' => 'active',
        ]);
        $service = app(PaymentManagementService::class);
        $data = [
            'student_id' => $student->id,
            'amount' => '100.00',
            'currency' => 'INR',
            'payment_method' => 'cash',
            'idempotency_key' => 'offline-payment-1',
            'transaction_reference' => 'CASH-001',
        ];

        $payment = $service->recordOffline($school, $data, $actor->id);
        $samePayment = $service->recordOffline($school, $data, $actor->id);

        $this->assertSame($payment->id, $samePayment->id);
        $this->assertSame('succeeded', $payment->status);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payment_receipts', ['payment_id' => $payment->id, 'amount_minor' => 10000]);

        $refundRequest = $service->requestRefund($school, [
            'payment_id' => $payment->id,
            'amount' => '100.00',
            'reason' => 'Duplicate cash collection',
        ], $actor->id);
        $refund = $service->approveRefund($school, $refundRequest->id, $actor->id);

        $this->assertSame('succeeded', $refund->status);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'refunded']);
        $this->assertDatabaseHas('refunds', ['id' => $refund->id, 'amount_minor' => 10000]);
    }
}
