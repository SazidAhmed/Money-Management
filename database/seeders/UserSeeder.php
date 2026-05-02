<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the application's default user.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('USER_EMAIL', 'user@example.com')],
            [
                'name' => env('USER_NAME', 'Demo User'),
                'password' => env('USER_PASSWORD', 'password123'),
                'email_verified_at' => now(),
                'is_active' => true,
                'is_admin' => false,
                'is_trashed' => false,
            ],
        );
    }
}