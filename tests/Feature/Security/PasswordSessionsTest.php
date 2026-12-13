<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordSessionsTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(User $user): string
    {
        $this->useSession('');
        $response = $this->post('/login', [
            'email' => $user->email, 'password' => 'password', 'remember' => 'on',
        ])->assertRedirect('/');

        return $response->getCookie(config('session.cookie'))->getValue();
    }

    private function useSession(string $id): void
    {
        // Simulate a separate browser request without reusing the cached user.
        Auth::forgetGuards();
        $this->app['session']->driver()->flush();
        $this->withCookie(config('session.cookie'), $id);
    }

    public function test_profile_change_renews_this_session_and_revokes_the_other_device(): void
    {
        $user = User::factory()->create();
        $other = $this->signIn($user);
        $current = $this->signIn($user);
        $this->assertNotSame($current, $other);
        $this->assertNotEmpty($user->fresh()->getRememberToken());

        $this->useSession($current);
        $response = $this->put('/profile', $user->only('name', 'email') + [
            'current_password' => 'password',
            'locale' => 'en', 'password' => 'new-fixture-pass', 'password_confirmation' => 'new-fixture-pass',
        ])->assertRedirect(route('profile.show'));
        $renewed = $response->getCookie(config('session.cookie'))->getValue();
        $this->assertNotSame($current, $renewed);
        $this->assertNull($user->fresh()->remember_token);
        $this->assertTrue(Hash::check('new-fixture-pass', $user->fresh()->password));

        $this->useSession($other);
        $this->get('/')->assertRedirect(route('login'));
        $this->useSession($current);
        $this->get('/profile')->assertRedirect(route('login'));
        $this->useSession($renewed);
        $this->get('/profile')->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_reset_revokes_all_target_sessions_and_leaves_admin_signed_in(): void
    {
        $target = User::factory()->create(['role' => 'editor']);
        $first = $this->signIn($target);
        $second = $this->signIn($target);
        $this->assertNotSame($first, $second);
        $this->useSession($second);
        $this->withCredentials()->getJson('/profile')->assertOk();
        $this->assertAuthenticatedAs($target);

        $admin = User::factory()->create(['role' => 'admin']);
        $operator = $this->signIn($admin);

        $this->useSession($operator);
        $this->put(route('panel.users.update', $target), $target->only('name', 'email', 'role') + [
            'password' => 'reset-fixture-pass', 'password_confirmation' => 'reset-fixture-pass',
        ])->assertRedirect(route('panel.users'));
        $this->assertNull($target->fresh()->remember_token);
        $this->useSession($first);
        $this->get('/panel')->assertRedirect(route('login'));
        $this->useSession($second);
        $this->withCredentials()->getJson('/profile')->assertUnauthorized();
        $this->useSession($operator);
        $this->get('/panel')->assertOk();
        $this->assertAuthenticatedAs($admin);
    }

    public function test_profile_preferences_preserve_other_sessions_and_remember_token(): void
    {
        $user = User::factory()->create();
        $other = $this->signIn($user);
        $current = $this->signIn($user);
        $token = $user->fresh()->getRememberToken();
        $this->useSession($current);
        $this->put('/profile', $user->only('name', 'email') + ['locale' => 'es', 'password' => ''])
            ->assertRedirect(route('profile.show'));
        $this->assertSame($token, $user->fresh()->getRememberToken());
        $this->useSession($other);
        $this->get('/profile')->assertOk();
    }

    public function test_an_old_session_with_only_the_user_id_cannot_be_upgraded_after_reset(): void
    {
        $user = User::factory()->create();
        $this->withSession([Auth::guard()->getName() => $user->id]);
        $user->replacePassword('new-fixture-pass');
        $user->save();
        $this->get('/profile')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_valid_remember_cookie_can_restore_access_but_not_after_a_password_change(): void
    {
        $user = User::factory()->create();
        $cookie = Auth::guard()->getRecallerName();
        $login = $this->post('/login', [
            'email' => $user->email, 'password' => 'password', 'remember' => 'on',
        ]);
        $remember = $login->getCookie($cookie)->getValue();
        $this->useSession('');
        $restored = $this->withCookie($cookie, $remember)->get('/profile')->assertOk();
        $this->assertTrue(Auth::viaRemember());
        $this->useSession($restored->getCookie(config('session.cookie'))->getValue());
        $this->get('/profile')->assertOk();

        $user->refresh()->replacePassword('new-fixture-pass');
        $user->save();
        $this->useSession('');
        $this->withCookie($cookie, $remember)->get('/profile')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_administrator_resetting_their_own_account_must_sign_in_again(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->useSession($this->signIn($admin));
        $this->put(route('panel.users.update', $admin), $admin->only('name', 'email', 'role') + [
            'current_password' => 'password',
            'password' => 'reset-fixture-pass', 'password_confirmation' => 'reset-fixture-pass',
        ])->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
