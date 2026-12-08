<?php

namespace Tests\Feature;

use Database\Seeders\PlasticTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SortPlastRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlasticTypeSeeder::class);
    }

    public function test_dashboard_route_renders_sortplast_shell(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('SortPlast');
        $response->assertSee('images/sortplast-logo-light.webp');
        $response->assertSee('images/sortplast-logo-dark.webp');
        $response->assertSee('Identify plastic resin codes');
        $response->assertSee('Scan Packaging Now');
    }

    public function test_scan_route_renders_camera_and_upload_controls(): void
    {
        $response = $this->get('/scan');

        $response->assertStatus(200);
        $response->assertSee('Live Camera');
        $response->assertSee('Upload from Gallery');
        $response->assertSee('Analyze Plastic Sign');
        $response->assertSee('0.78');
    }

    public function test_history_route_accepts_type_filter(): void
    {
        $response = $this->get('/history?type=PET');

        $response->assertStatus(200);
        $response->assertSee('Scan History');
        $response->assertSee('value="PET" selected', false);
    }

    public function test_scan_details_route_renders_missing_state_for_unknown_id(): void
    {
        $response = $this->get('/scans/sample-pet-01');

        $response->assertStatus(200);
        $response->assertSee('Scan record not found');
    }

    public function test_account_route_renders_sign_in_and_registration_forms(): void
    {
        $response = $this->get('/account');

        $response->assertStatus(200);
        $response->assertSee('data-page="account"', false);
        $response->assertSee('Account &amp; Scan History', false);
        $response->assertSee('Sign In');
        $response->assertSee('Create Account');
    }
}
