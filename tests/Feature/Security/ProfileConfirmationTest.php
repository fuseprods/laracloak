<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_change_requires_confirmation_before_saving_any_preferences(): void
    {
        $user = User::factory()->create(['locale' => 'en']);
        $original = $user->only('name', 'email', 'locale');
        $changes = ['name' => 'New name', 'email' => 'updated@example.test', 'locale' => 'es'];

        $this->actingAs($user)->withSession(['locale' => 'en'])->from('/profile')->put('/profile?lang=es', $changes)
            ->assertRedirect('/profile')
            ->assertSessionHas('locale', 'en')
            ->assertSessionHasErrors(['current_password' => 'Introduce tu contraseña actual para cambiar el correo o la contraseña.']);
        $this->assertSame($original, $user->fresh()->only('name', 'email', 'locale'));

        $this->put('/profile', $changes + ['current_password' => 'password'])
            ->assertRedirect(route('profile.show'))->assertSessionHasNoErrors();
        $this->assertSame($changes, $user->fresh()->only('name', 'email', 'locale'));
    }

    public function test_password_only_change_rejects_missing_or_wrong_confirmation_and_never_flashes_secrets(): void
    {
        $user = User::factory()->create(['locale' => 'en']);
        $original = $user->only('password', 'remember_token');
        $changes = $user->only('name', 'email', 'locale') + [
            'password' => 'updated-fixture-pass', 'password_confirmation' => 'updated-fixture-pass',
        ];

        $this->actingAs($user)->from('/profile');
        foreach ([
            '' => 'Enter your current password to change your email or password.',
            'incorrect-fixture-pass' => 'Your current password is incorrect.',
        ] as $attempt => $error) {
            $this->put('/profile', $changes + ['current_password' => $attempt])
                ->assertRedirect('/profile')
                ->assertSessionHasErrors(['current_password' => $error])
                ->assertSessionMissingInput(['current_password', 'password', 'password_confirmation']);
            $this->assertSame($original, $user->fresh()->only('password', 'remember_token'));
        }
    }

    public function test_admin_editing_their_own_account_cannot_skip_confirmation_or_save_partial_changes(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'locale' => 'en']);
        $other = User::factory()->create();
        $original = $admin->only('role', 'email', 'password');
        $this->actingAs($admin)->get(route('panel.users.edit', $admin))->assertOk()
            ->assertSee('name="current_password"', false);
        $this->get(route('panel.users.edit', $other))->assertOk()
            ->assertDontSee('name="current_password"', false);

        $this->putJson(route('panel.users.update', $admin), [
            'name' => $admin->name, 'email' => 'updated@example.test', 'role' => 'user',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->putJson(route('panel.users.update', $admin), $admin->only('name', 'email', 'role') + [
            'password' => 'updated-fixture-pass', 'password_confirmation' => 'updated-fixture-pass',
            'current_password' => 'incorrect-fixture-pass',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->assertSame($original, $admin->fresh()->only('role', 'email', 'password'));
        $this->assertDatabaseMissing('audit_logs', ['action' => 'user_updated', 'target_id' => $admin->id]);
    }

    public function test_invalid_profile_fields_do_not_count_as_failed_password_attempts(): void
    {
        $user = User::factory()->create(['locale' => 'en']);
        $this->actingAs($user);
        $change = ['email' => 'updated@example.test', 'locale' => 'en', 'current_password' => 'password'];
        for ($i = 0; $i < 5; $i++) {
            $this->putJson('/profile', $change)
                ->assertJsonValidationErrors('name')->assertJsonMissingValidationErrors('current_password');
        }

        $this->put('/profile', $change + ['name' => $user->name])
            ->assertRedirect(route('profile.show'))->assertSessionHasNoErrors();
        $this->assertSame($change['email'], $user->fresh()->email);
    }

    public function test_confirmation_attempts_are_limited_across_forms_without_blocking_ordinary_preferences(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'locale' => 'en']);
        $this->actingAs($admin);
        $change = ['name' => $admin->name, 'email' => 'updated@example.test'];
        for ($i = 0; $i < 5; $i++) {
            $this->putJson('/profile', $change + ['locale' => 'en', 'current_password' => 'wrong'])
                ->assertJsonPath('errors.current_password.0', 'Your current password is incorrect.');
        }

        $this->put('/profile', ['name' => 'New name', 'email' => $admin->email, 'locale' => 'en'])
            ->assertRedirect(route('profile.show'))->assertSessionHasNoErrors();
        $this->assertSame('New name', $admin->fresh()->name);

        $update = $change + ['role' => 'admin', 'current_password' => 'password'];
        $this->putJson(route('panel.users.update', $admin), $update)
            ->assertJsonPath('errors.current_password.0', 'Too many password attempts. Try again in a minute.');
        $this->assertSame($admin->email, $admin->fresh()->email);
        $this->travel(61)->seconds();
        $this->put(route('panel.users.update', $admin), $update)
            ->assertRedirect(route('panel.users'))->assertSessionHasNoErrors();
        $this->assertSame($change['email'], $admin->fresh()->email);
    }
}
