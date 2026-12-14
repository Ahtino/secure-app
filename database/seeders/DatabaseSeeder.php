<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Fictional test account for the classroom demo
        User::updateOrCreate(
            ['email' => 'demo@example.test'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('Demo-Pass-2026!'), // stored hashed (bcrypt)
            ]
        );
    }
}