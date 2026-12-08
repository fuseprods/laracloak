<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_throttles_repeated_failures_and_recovers(): void
    {
        $user = User::factory()->create(['password' => Hash::make('fixture-password')]);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'incorrect'])->assertRedirect();
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'fixture-password'])
            ->assertStatus(429)
            ->assertHeader('Retry-After');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', ['email' => $user->email, 'password' => 'fixture-password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_first_administrator_requires_configuration(): void
    {
        // Establish the precondition inside RefreshDatabase's transaction, including
        // when explicitly verifying an existing development database.
        User::where('role', 'admin')->update(['role' => 'user']);
        config(['auth.initial_admin.email' => null, 'auth.initial_admin.password' => null]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Set INITIAL_ADMIN_EMAIL');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeding_is_repeatable(): void
    {
        User::where('role', 'admin')->update(['role' => 'user']);
        config(['auth.initial_admin.email' => 'admin@example.test', 'auth.initial_admin.password' => 'unique-fixture-password']);
        $this->seed(DatabaseSeeder::class);

        config(['auth.initial_admin.email' => null, 'auth.initial_admin.password' => null]);
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('role', 'admin')->sole();
        $this->assertSame('admin@example.test', $admin->email);
        $this->assertTrue(Hash::check('unique-fixture-password', $admin->password));
    }
}
