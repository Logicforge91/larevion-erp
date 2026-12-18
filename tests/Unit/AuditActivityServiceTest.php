<?php

namespace Tests\Unit;

use App\Services\AuditActivityService;
use PHPUnit\Framework\TestCase;

class AuditActivityServiceTest extends TestCase
{
    public function test_audit_actions_are_normalized_to_filterable_modules(): void
    {
        $service = new AuditActivityService;

        $this->assertSame('roles', $service->moduleForAction('role.permissions.updated'));
        $this->assertSame('users', $service->moduleForAction('platform.user.status_changed'));
        $this->assertSame('schools', $service->moduleForAction('platform.school.updated'));
        $this->assertSame('payments', $service->moduleForAction('fee_payment.recorded'));
        $this->assertSame('payments', $service->moduleForAction('platform.subscription_payment.created'));
        $this->assertSame('payments', $service->moduleForAction('refund.approved'));
        $this->assertSame('students', $service->moduleForAction('student.deleted'));
        $this->assertSame('attendance', $service->moduleForAction('attendance.approved'));
    }

    public function test_timeline_exposes_the_supported_module_filters(): void
    {
        $modules = (new AuditActivityService)->modules();

        $this->assertContains('roles', $modules);
        $this->assertContains('users', $modules);
        $this->assertContains('schools', $modules);
        $this->assertContains('payments', $modules);
    }
}
