<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Checks application HTTP responses and API error envelopes used by the mobile client.
 */
class ApplicationHttpTest extends TestCase
{
    /**
     * Confirm the Laravel application homepage remains reachable.
     */
    public function test_application_homepage_responds_successfully(): void
    {
        $this->get('/')->assertOk();
    }

    /**
     * API unknown routes use the error envelope from SRS and API > API conventions.
     */
    public function test_unknown_api_route_returns_the_not_found_envelope(): void
    {
        $this->getJson('/api/v1/does-not-exist')
            ->assertNotFound()
            ->assertExactJson([
                'status' => 'error',
                'code' => 'not_found',
                'message' => 'Not found.',
            ]);
    }

    /**
     * Protected API routes reject missing tokens using SRS and API > API conventions.
     */
    public function test_protected_api_route_returns_the_unauthenticated_envelope(): void
    {
        $this->getJson('/api/v1/user')
            ->assertUnauthorized()
            ->assertExactJson([
                'status' => 'error',
                'code' => 'unauthenticated',
                'message' => 'Unauthenticated.',
            ]);
    }
}
