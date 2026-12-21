<?php

namespace Tests\Unit;

use App\Support\AdmissionFormConfiguration;
use Tests\TestCase;

class AdmissionFormConfigurationTest extends TestCase
{
    public function test_class_and_section_options_are_empty_until_a_school_configures_them(): void
    {
        $fields = collect(app(AdmissionFormConfiguration::class)->sections())
            ->flatMap(fn (array $section): array => $section['fields'])
            ->keyBy('name');

        $this->assertSame([], $fields->get('class')['options']);
        $this->assertSame([], $fields->get('section')['options']);
    }
}
