<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed a verified demo user that can log in with the password "password".
     */
    public function run(): void
    {
        $user = User::query()->firstOrNew(['email' => 'demo@fitpilot.test']);

        $user->first_name = 'Demo';
        $user->last_name = 'User';
        $user->password = Hash::make('password');
        $user->email_verified_at = now();
        $user->save();
    }
}
