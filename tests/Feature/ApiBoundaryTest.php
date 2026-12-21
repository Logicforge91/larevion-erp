<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiBoundaryTest extends TestCase
{
    public function test_authenticated_api_resources_reject_guests(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->getJson('/api/v1/subjects')
            ->assertUnauthorized();
    }

    public function test_login_requires_all_input_before_attempting_authentication(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['login', 'password']);
    }

    public function test_public_school_registration_rejects_empty_documents(): void
    {
        $this->postJson('/api/v1/platform/schools', [
            'name' => 'Synthetic School',
            'owner_name' => 'Synthetic Owner',
            'owner_email' => 'owner@example.test',
            'documents' => [],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['documents']);
    }

    public function test_unknown_api_resources_return_not_found(): void
    {
        $this->getJson('/api/v1/does-not-exist')
            ->assertNotFound();
    }
}
