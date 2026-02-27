<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{

    use WithoutModelEvents;
    /**
     * Seed the application's database.
     * Run: php artisan db:seed
     */
    public function run(): void
    {
        // Create a default API user for testing
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'     => 'Admin User',
                'email'    => 'admin@example.com',
                'password' => Hash::make('password'),
            ]
        );

        $this->command->info('✅ Default user created: admin@example.com / password');
        $this->command->info('✅ Tables: users, diseases, csv_uploads, personal_access_tokens');
    }
}
