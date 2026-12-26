<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_every_response_forbids_being_shown_in_a_frame_and_sniffing()
    {
        $response = $this->getJson('/api/user');

        $response->assertStatus(401)
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("object-src 'none'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_the_policy_still_allows_what_the_portal_pages_load()
    {
        $policy = $this->get('/up')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('https://fonts.googleapis.com', $policy);
        $this->assertStringContainsString('https://fonts.gstatic.com', $policy);
        $this->assertStringContainsString('https://res.cloudinary.com', $policy);
        $this->assertStringContainsString('data:', $policy);
    }

    public function test_strict_transport_security_is_sent_only_over_https()
    {
        $this->get('http://localhost/up')->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/up')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }
}
