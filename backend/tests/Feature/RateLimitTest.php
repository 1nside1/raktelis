<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Rate limits must count each visitor by their real IP address. These tests need no working database. */
class RateLimitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'broken']);
    }

    public function test_one_visitor_has_one_counter_behind_different_proxies(): void
    {
        $this->assertSame(29, $this->requestsLeft(['CF-Connecting-IP' => '198.51.100.1', 'X-Forwarded-For' => '198.51.100.1, 172.64.0.1']));
        $this->assertSame(28, $this->requestsLeft(['CF-Connecting-IP' => '198.51.100.1', 'X-Forwarded-For' => '198.51.100.1, 172.64.0.2']));
    }

    public function test_two_visitors_behind_the_same_proxy_have_their_own_counters(): void
    {
        $this->assertSame(29, $this->requestsLeft(['CF-Connecting-IP' => '198.51.100.1', 'X-Forwarded-For' => '172.64.0.1']));
        $this->assertSame(29, $this->requestsLeft(['CF-Connecting-IP' => '198.51.100.2', 'X-Forwarded-For' => '172.64.0.1']));
    }

    public function test_a_fake_ip_header_does_not_get_past_the_limit(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            $this->requestsLeft(['CF-Connecting-IP' => '198.51.100.1']);
        }

        foreach (['X-Forwarded-For', 'True-Client-IP', 'X-Real-IP', 'Forwarded'] as $header) {
            $value = $header === 'Forwarded' ? 'for=203.0.113.7' : '203.0.113.7';

            $this->getJson('/api/health/db', ['CF-Connecting-IP' => '198.51.100.1', $header => $value])
                ->assertStatus(429);
        }
    }

    public function test_a_fake_forwarded_header_is_ignored_without_cloudflare(): void
    {
        $this->assertSame(29, $this->requestsLeft(['X-Forwarded-For' => '203.0.113.1']));
        $this->assertSame(28, $this->requestsLeft(['X-Forwarded-For' => '203.0.113.2']));
    }

    /** Sends one request and returns how many the visitor has left in this minute. */
    private function requestsLeft(array $headers): int
    {
        return (int) $this->getJson('/api/health/db', $headers)->headers->get('X-RateLimit-Remaining');
    }
}
