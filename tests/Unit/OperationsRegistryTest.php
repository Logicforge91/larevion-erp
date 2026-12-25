<?php

namespace Tests\Unit;

use App\Support\OperationsRegistry;
use Tests\TestCase;

class OperationsRegistryTest extends TestCase
{
    public function test_module_catalog_keeps_expected_screen_metadata(): void
    {
        $this->assertSame([
            'front-office', 'hr', 'payroll', 'library', 'transport', 'hostel', 'inventory', 'lms',
            'communication', 'health', 'events', 'certificates', 'id-cards', 'reports', 'help-desk', 'settings',
        ], OperationsRegistry::modules());

        $lms = OperationsRegistry::moduleConfig('lms');

        $this->assertSame('LMS', $lms['label']);
        $this->assertSame('courses', $lms['default']);
        $this->assertSame('Courses', $lms['screens']['courses']['label']);
        $this->assertSame('Add record', $lms['screens']['courses']['action']);
    }

    public function test_specialized_screens_remain_separate_from_generic_records(): void
    {
        $this->assertFalse(OperationsRegistry::usesGenericRecords('lms', 'courses'));
        $this->assertFalse(OperationsRegistry::usesGenericRecords('front-office', 'enquiries'));
        $this->assertFalse(OperationsRegistry::usesGenericRecords('settings', 'payment'));
        $this->assertFalse(OperationsRegistry::usesGenericRecords('settings', 'data-management'));
        $this->assertTrue(OperationsRegistry::usesGenericRecords('lms', 'unknown'));
    }
}
