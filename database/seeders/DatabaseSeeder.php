<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Group;
use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::transaction(function () {
            if (! User::where('role', 'admin')->exists()) {
                $email = config('auth.initial_admin.email');
                $password = config('auth.initial_admin.password');
                if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! is_string($password)
                    || strlen($password) < 16 || strlen($password) > 72) {
                    throw new \RuntimeException('Set INITIAL_ADMIN_EMAIL and a unique INITIAL_ADMIN_PASSWORD of 16 to 72 bytes before seeding.');
                }

                User::create(['name' => 'Admin', 'email' => $email, 'password' => Hash::make($password), 'role' => 'admin']);
            }

            Group::firstOrCreate(['name' => 'Analyst'], ['description' => 'Group with general view permissions']);
            Category::firstOrCreate(['name' => 'General'], ['description' => 'General pages']);
        });
    }
}
