<?php

namespace Tests\Feature;

use Tests\TestCase;

class CorsAndHealthApiTest extends TestCase
{
    public function test_health_endpoint_returns_ok_json(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('service', 'laravel-ai-language-api');
    }

    public function test_cors_preflight_allows_frontend_origin_and_authorization_header(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'http://127.0.0.1:5173',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'Authorization, Content-Type, Accept',
        ])->options('/api/conversations');

        $response->assertStatus(204);
        $this->assertSame('http://127.0.0.1:5173', $response->headers->get('Access-Control-Allow-Origin'));
    }
}
