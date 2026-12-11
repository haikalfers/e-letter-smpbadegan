<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_requires_active_username_and_first_password_change(): void
    {
        $user = User::factory()->create(['must_change_password' => true, 'is_active' => false]);
        $credentials = ['username' => $user->username, 'password' => 'password'];
        $this->post('/login', $credentials)->assertSessionHasErrors('username');
        $user->update(['is_active' => true]);
        $this->post('/login', $credentials)->assertRedirect('/password');
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->get('/beranda')->assertRedirect('/password');
        $this->put('/password', ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertRedirect('/dashboard');
        $this->get('/beranda')->assertOk();
        $this->get('/admin')->assertForbidden();
        $user->refresh()->update(['is_active' => false]);
        $this->actingAs($user)->get('/beranda')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_admin_has_separate_dashboard_and_login_is_audited(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->post('/login', ['username' => $user->username, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->get('/admin')->assertOk();
        $this->get('/beranda')->assertForbidden();
        $this->assertDatabaseHas('activity_logs', ['actor_id' => $user->id, 'action' => 'admin.login']);
        $this->get('/register')->assertNotFound();
    }
}
