<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_is_authenticated(): void
    {
        $response = $this->post('/account/register', [
            'name' => 'Bima Juliansyah',
            'email' => 'Bima@Example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'copy_guest_scans' => '1',
        ]);

        $response->assertRedirect('/account');
        $response->assertSessionHas('status');

        $this->assertAuthenticated();
        $user = User::where('email', 'bima@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Bima Juliansyah', $user->name);
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_duplicate_email_registration_is_rejected(): void
    {
        User::factory()->create(['email' => 'raihan@example.com']);

        $response = $this->from('/account')->post('/account/register', [
            'name' => 'Raihan Zaky',
            'email' => 'raihan@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect('/account');
        $response->assertSessionHasErrorsIn('register', ['email']);
        $this->assertGuest();
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'name' => 'SortPlast Tester',
            'email' => 'tester@example.com',
            'password' => 'password123',
        ]);

        $badLogin = $this->from('/account')->post('/account/login', [
            'email' => 'tester@example.com',
            'password' => 'wrong-password',
        ]);
        $badLogin->assertRedirect('/account');
        $badLogin->assertSessionHasErrorsIn('login', ['email']);
        $this->assertGuest();

        $goodLogin = $this->post('/account/login', [
            'email' => 'tester@example.com',
            'password' => 'password123',
        ]);
        $goodLogin->assertRedirect('/account');
        $this->assertAuthenticatedAs($user);

        $page = $this->get('/account');
        $page->assertStatus(200);
        $page->assertSee('SortPlast Tester');
        $page->assertSee('Signed In (Supabase)');

        $logout = $this->post('/account/logout');
        $logout->assertRedirect('/account');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_update_display_name(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);

        $response = $this->actingAs($user)->patch('/account/profile', [
            'name' => 'Updated Name',
        ]);

        $response->assertRedirect('/account');
        $this->assertSame('Updated Name', $user->fresh()->name);
    }

    public function test_authenticated_user_can_delete_account_with_current_password(): void
    {
        $user = User::factory()->create([
            'email' => 'delete@example.com',
            'password' => 'mysecret99',
        ]);

        $badDelete = $this->actingAs($user)->from('/account')->delete('/account', [
            'current_password' => 'nope123',
        ]);
        $badDelete->assertRedirect('/account');
        $badDelete->assertSessionHasErrorsIn('deleteAccount', ['current_password']);
        $this->assertDatabaseHas('users', ['id' => $user->id]);

        $goodDelete = $this->actingAs($user)->delete('/account', [
            'current_password' => 'mysecret99',
        ]);
        $goodDelete->assertRedirect('/account');
        $goodDelete->assertSessionHas('status');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_guest_is_redirected_when_accessing_protected_account_mutations(): void
    {
        $this->patch('/account/profile', ['name' => 'Test'])->assertRedirect('/login');
        $this->delete('/account', ['current_password' => 'secret123'])->assertRedirect('/login');
        $this->get('/login')->assertRedirect('/account');
    }
}
