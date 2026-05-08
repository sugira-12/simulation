<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_loads(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_dashboard_endpoint_returns_metrics(): void
    {
        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'active_ussd_sessions',
                'locked_accounts',
                'fraud_attempts',
                'open_emergency_alerts',
                'loan_status',
                'user_demographics',
                'heatmap',
                'ai_recommendations',
                'queue',
            ]);
    }

    public function test_ussd_callback_returns_menu_text(): void
    {
        $this->post('/api/ussd/callback', [
            'phone' => '+250788000111',
            'serviceCode' => '*182#',
            'text' => '',
            'sessionId' => 'TEST-USSD-001',
        ])
            ->assertOk()
            ->assertSeeText('CON');
    }
}
