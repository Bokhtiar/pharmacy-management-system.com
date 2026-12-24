<?php

namespace Tests\Feature\Auth;

use App\Enums\LoginEventType;
use App\Models\User;
use App\Models\UserLoginLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_log_in_and_the_login_is_recorded(): void
    {
        $user = User::factory()->create();

        $this->get(route('login'))->assertOk()->assertSee('Remember me');
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('home'))
            ->assertCookieMissing(Auth::guard()->getRecallerName());

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $log = UserLoginLog::sole();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame(LoginEventType::LoginSuccess, $log->event_type);
        $this->assertSame('127.0.0.1', $log->ip_address);
        $this->get(route('home'))->assertOk()->assertSee($user->full_name);
    }

    public function test_remember_me_sets_a_working_cookie(): void
    {
        $user = User::factory()->create();

        $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password', 'remember' => '1']);

        $name = Auth::guard()->getRecallerName();
        $cookie = $response->getCookie($name);
        $this->assertNotNull($cookie);

        $this->flushSession();
        Auth::forgetGuards();
        $this->withCookie($name, $cookie->getValue())->get(route('home'))->assertOk();
    }

    public function test_a_wrong_password_is_rejected_and_recorded(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
        $log = UserLoginLog::sole();
        $this->assertSame([$user->id, $user->email], [$log->user_id, $log->attempted_email]);
        $this->assertSame(LoginEventType::LoginFailed, $log->event_type);
    }

    public function test_an_unknown_email_is_recorded_without_a_user(): void
    {
        $this->post(route('login.store'), ['email' => 'nobody@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');

        $log = UserLoginLog::sole();
        $this->assertNull($log->user_id);
        $this->assertSame('nobody@example.com', $log->attempted_email);
    }

    public function test_inactive_and_deleted_users_cannot_log_in(): void
    {
        $inactive = User::factory()->inactive()->create();
        $deleted = User::factory()->create();
        $deleted->delete();

        foreach ([$inactive, $deleted] as $user) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        $this->assertSame(2, UserLoginLog::where('event_type', LoginEventType::LoginFailed)->count());
    }

    public function test_a_user_deactivated_while_logged_in_is_logged_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get(route('home'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_validates_its_input(): void
    {
        $this->post(route('login.store'), ['email' => 'not-an-email'])->assertSessionHasErrors(['email', 'password']);
        $this->assertSame(0, UserLoginLog::count());
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(5, UserLoginLog::count());
    }

    public function test_logout_is_recorded(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame(LoginEventType::Logout, UserLoginLog::sole()->event_type);
    }

    public function test_a_user_can_change_their_password(): void
    {
        $user = User::factory()->create();
        $token = $user->remember_token;

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('password.edit'))->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password_hash));
        $this->assertNotSame($token, $user->fresh()->remember_token);
        $this->get(route('password.edit'))->assertOk();
    }

    public function test_changing_the_password_needs_the_current_one(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'wrong',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password_hash));
    }
}
