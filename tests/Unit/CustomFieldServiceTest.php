<?php

namespace Tests\Unit;

use App\Models\CustomFieldDefinition;
use App\Services\CustomFieldService;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;

class CustomFieldServiceTest extends TestCase
{
    public function test_typed_custom_field_rules_and_values_are_resolved(): void
    {
        $definition = (new CustomFieldDefinition)->forceFill([
            'key' => 'medical_id',
            'field_type' => 'select',
            'options' => ['yes' => 'Yes', 'no' => 'No'],
            'is_required' => true,
        ]);
        $service = new CustomFieldService;

        $rules = $service->validationRules(new Collection([$definition]));

        $this->assertArrayHasKey('custom_fields.medical_id', $rules);
        $this->assertContains('required', $rules['custom_fields.medical_id']);
        $this->assertSame('yes', $service->inputValue($definition, ' yes '));
    }
}
