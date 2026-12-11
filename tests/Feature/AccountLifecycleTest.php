<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\AccountPassword;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AccountLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.connections.browser' => config('database.connections.sqlite'),
            'session.driver' => 'database',
            'session.connection' => 'browser',
            'session.table' => 'browser_sessions',
        ]);
        Schema::connection('browser')->create('browser_sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity');
        });
    }

    /** @param array<string,string> $cookies */
    private function visit(array &$cookies, string $method, string $url, array $input = []): TestResponse
    {
        app('auth')->forgetGuards();
        app('session')->forgetDrivers();
        app()->forgetInstance('session.store');
        app('redirect')->setSession(app('session.store'));
        app('cookie')->flushQueuedCookies();
        $response = $this->call($method, $url, $input, $cookies);
        foreach ($response->headers->getCookies() as $cookie) {
            $cookies[$cookie->getName()] = $cookie->getValue();
        }

        return $response;
    }

    private function login(array &$cookies, User $user, string $password = 'password', bool $remember = false): TestResponse
    {
        return $this->visit($cookies, 'POST', '/login', ['username' => $user->username, 'password' => $password, 'remember' => $remember]);
    }

    public function test_password_change_keeps_only_current_browser_and_rejects_replayed_session(): void
    {
        $user = User::factory()->create();
        $current = $other = [];
        $this->login($current, $user)->assertRedirect('/dashboard');
        $this->login($other, $user)->assertRedirect('/dashboard');
        $this->visit($other, 'GET', '/beranda')->assertOk();
        $row = DB::connection('browser')->table('browser_sessions')->where('id', session()->getId())->first();
        $this->visit($current, 'PUT', '/password', [
            'current_password' => 'password', 'password' => 'changed-password', 'password_confirmation' => 'changed-password',
        ])->assertRedirect('/dashboard');
        $this->assertDatabaseMissing('browser_sessions', ['id' => $row->id], 'browser');
        DB::connection('browser')->table('browser_sessions')->insert((array) $row);
        $this->visit($other, 'GET', '/beranda')->assertRedirect('/login');
        $this->visit($current, 'GET', '/beranda')->assertOk();
    }

    public function test_reset_revokes_remember_cookie_and_replaces_credentials(): void
    {
        $user = User::factory()->create();
        $browser = [];
        $this->login($browser, $user, remember: true)->assertRedirect('/dashboard');
        $name = auth()->guard()->getRecallerName();
        $rememberOnly = [$name => $browser[$name]];
        $this->visit($rememberOnly, 'GET', '/beranda')->assertOk();
        $temporary = AccountPassword::reset($user);
        $this->visit($rememberOnly, 'GET', '/beranda')->assertRedirect('/login');
        $oldCookie = [$name => $browser[$name]];
        $this->visit($oldCookie, 'GET', '/beranda')->assertRedirect('/login');
        $this->login($browser, $user)->assertSessionHasErrors('username');
        $this->login($browser, $user, $temporary)->assertRedirect('/password');
        $this->visit($browser, 'GET', '/beranda')->assertRedirect('/password');
    }

    public function test_dormant_session_and_unversioned_session_do_not_gain_access(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $dormant = $staff = [];
        $this->login($dormant, $user)->assertRedirect();
        session()->forget('auth_version');
        session()->save();
        $this->visit($dormant, 'GET', '/beranda')->assertRedirect('/login');
        $this->login($dormant, $user)->assertRedirect();
        $row = DB::connection('browser')->table('browser_sessions')->where('id', session()->getId())->first();
        $this->login($staff, $admin)->assertRedirect();
        $this->visit($staff, 'POST', route('users.toggle', $user))->assertRedirect();
        $this->visit($staff, 'POST', route('users.toggle', $user))->assertRedirect();
        DB::connection('browser')->table('browser_sessions')->insert((array) $row);
        $this->visit($dormant, 'GET', '/beranda')->assertRedirect('/login');
    }

    public function test_restore_preserves_identity_and_activity_and_replaces_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = [];
        $this->login($staff, $admin)->assertRedirect();
        foreach ([true, false] as $active) {
            $user = User::factory()->create(['is_active' => $active]);
            $profile = $user->studentProfile()->create(['nis' => 'test-'.$user->id]);
            $this->visit($staff, 'DELETE', route('users.destroy', $user))->assertRedirect();
            $this->visit($staff, 'POST', route('users.restore', $user->id))->assertRedirect();
            $temporary = str(session('status'))->after('Kata sandi sementara: ')->toString();
            $restored = $user->fresh();
            $this->assertSame($active, $restored->is_active);
            $this->assertTrue($restored->must_change_password);
            $this->assertTrue($profile->is($restored->studentProfile));
            $this->assertNotSame($user->remember_token, $restored->remember_token);
            $browser = [];
            $this->login($browser, $restored)->assertSessionHasErrors('username');
            $result = $this->login($browser, $restored, $temporary);
            if ($active) {
                $result->assertRedirect('/password');
            } else {
                $result->assertSessionHasErrors('username');
            }
        }
    }

    public function test_non_admin_cannot_reset_or_restore_another_account(): void
    {
        $student = User::factory()->create();
        $target = User::factory()->create();
        $browser = [];
        $this->login($browser, $student)->assertRedirect();
        $this->visit($browser, 'POST', route('users.reset', $target))->assertForbidden();
        $this->assertSame($target->password, $target->fresh()->password);
        $target->delete();
        $this->visit($browser, 'POST', route('users.restore', $target->id))->assertForbidden();
        $this->assertTrue($target->fresh()->trashed());
    }

    public function test_failed_restoration_rolls_back_credentials_identity_and_audit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $user->delete();
        ActivityLog::creating(function (ActivityLog $entry): void {
            if ($entry->action === 'user.restored') {
                throw new \RuntimeException('Audit unavailable');
            }
        });
        $this->actingAs($admin)->post(route('users.restore', $user->id))->assertServerError();
        $after = User::onlyTrashed()->findOrFail($user->id);
        $this->assertSame($user->password, $after->password);
        $this->assertSame($user->auth_version, $after->auth_version);
        $this->assertDatabaseMissing('activity_logs', ['action' => 'user.password_reset', 'subject_id' => $user->id]);
    }
}
