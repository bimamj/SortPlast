<?php

namespace Tests\Feature;

use App\Models\Scan;
use App\Models\User;
use Database\Seeders\PlasticTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ScanIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlasticTypeSeeder::class);
    }

    private function fakePngUpload(string $name = 'scan.png'): UploadedFile
    {
        // Minimal 1x1 PNG bytes so tests do not depend on PHP's GD extension.
        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );

        return UploadedFile::fake()->createWithContent($name, $pngBytes);
    }

    public function test_authenticated_scan_persists_detection_and_renders_details(): void
    {
        Storage::fake('public');
        Http::fake([
            '*/api/v1/detect/' => Http::response([
                'success' => true,
                'image_width' => 800,
                'image_height' => 600,
                'threshold_used' => 0.78,
                'detections' => [
                    [
                        'label' => 'PET',
                        'confidence' => 0.89,
                        'bbox' => [120, 95, 310, 285],
                    ],
                ],
            ], 200),
        ]);

        $user = User::factory()->create();
        $file = $this->fakePngUpload('bottle.png');

        $response = $this->actingAs($user)->postJson('/scan', [
            'image' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'detected');

        $scan = Scan::first();
        $this->assertNotNull($scan);
        $this->assertSame($user->id, $scan->user_id);
        $this->assertSame('detected', $scan->status);
        $this->assertSame([120, 95, 310, 285], $scan->bbox_json);
        Storage::disk('public')->assertExists($scan->image_path);

        $details = $this->actingAs($user)->get('/scans/' . $scan->id);
        $details->assertStatus(200)
            ->assertSee('Polyethylene Terephthalate')
            ->assertSee('How to Dispose Properly')
            ->assertSee('[120, 95, 310, 285]')
            ->assertSee('data-confidence-display', false)
            ->assertSee('data-confidence-toggle', false)
            ->assertSee('Show Confidence');

        $history = $this->actingAs($user)->get('/history?type=PET');
        $history->assertStatus(200)
            ->assertSee('Polyethylene Terephthalate')
            ->assertSee('data-confidence-display', false)
            ->assertSee('data-confidence-toggle', false)
            ->assertSee('Show Confidence');

        $home = $this->actingAs($user)->get('/');
        $home->assertStatus(200)
            ->assertSee('data-confidence-display', false)
            ->assertSee('data-confidence-toggle', false)
            ->assertSee('Show Confidence');
    }

    public function test_no_detection_response_saves_not_found_record(): void
    {
        Storage::fake('public');
        Http::fake([
            '*/api/v1/detect/' => Http::response([
                'success' => true,
                'image_width' => 640,
                'image_height' => 480,
                'detections' => [],
            ], 200),
        ]);

        $user = User::factory()->create();
        $file = $this->fakePngUpload('blank.png');

        $response = $this->actingAs($user)->postJson('/scan', [
            'image' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'not_found');

        $scan = Scan::first();
        $this->assertNotNull($scan);
        $this->assertSame('not_found', $scan->status);
        $this->assertNull($scan->plastic_type_id);
    }

    public function test_django_timeout_returns_503_and_cleans_orphan_file(): void
    {
        Storage::fake('public');
        Http::fake([
            '*/api/v1/detect/' => function () {
                throw new ConnectionException('Connection timed out');
            },
        ]);

        $user = User::factory()->create();
        $file = $this->fakePngUpload('timeout.png');

        $response = $this->actingAs($user)->postJson('/scan', [
            'image' => $file,
        ]);

        $response->assertStatus(503)
            ->assertJsonPath('status', 'failed');

        $this->assertSame(0, Scan::count());
        $this->assertSame([], Storage::disk('public')->allFiles('scans'));
    }

    public function test_users_cannot_view_or_delete_other_users_scans(): void
    {
        Storage::fake('public');
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $path = $this->fakePngUpload('a.png')->store('scans', 'public');
        $scan = Scan::create([
            'user_id' => $userA->id,
            'plastic_type_id' => null,
            'image_path' => $path,
            'confidence' => 0.85,
            'bbox_json' => [10, 10, 100, 100],
            'status' => 'detected',
        ]);

        $this->actingAs($userB)->get('/scans/' . $scan->id)->assertStatus(404);
        $this->actingAs($userB)->delete('/scans/' . $scan->id)->assertStatus(404);
        $this->assertDatabaseHas('scans', ['id' => $scan->id]);

        $this->actingAs($userA)->delete('/scans/' . $scan->id)->assertRedirect('/history');
        $this->assertDatabaseMissing('scans', ['id' => $scan->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_guest_scans_can_be_claimed_on_registration(): void
    {
        Storage::fake('public');
        Http::fake([
            '*/api/v1/detect/' => Http::response([
                'success' => true,
                'image_width' => 640,
                'image_height' => 480,
                'detections' => [
                    ['label' => 'PP', 'confidence' => 0.84, 'bbox' => [50, 50, 200, 200]],
                ],
            ], 200),
        ]);

        $file = $this->fakePngUpload('tub.png');
        $scanResp = $this->postJson('/scan', ['image' => $file]);
        $scanResp->assertStatus(200);

        $scan = Scan::first();
        $this->assertNull($scan->user_id);

        $regResp = $this->post('/account/register', [
            'name' => 'New Recycler',
            'email' => 'recycler@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'copy_guest_scans' => '1',
        ]);
        $regResp->assertRedirect('/account');

        $user = User::where('email', 'recycler@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame($user->id, $scan->fresh()->user_id);
    }
}
