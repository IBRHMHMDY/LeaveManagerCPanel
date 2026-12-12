<?php

// database/seeders/AdminSeeder.php
declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('mobile.admin_email');
        $password = config('mobile.admin_password');
        if (blank($email)) {
            $this->command?->error('ADMIN_EMAIL is not set in .env');

            return;
        }
        $user = User::query()->where('email', $email)->first();
        if ($user === null) {
            if (blank($password)) {
                $this->command?->error('ADMIN_PASSWORD is required to create the admin user');

                return;
            }
            $user = new User;
            $user->name = 'System Admin';
            $user->email = $email;
            $user->password = $password; // hashed automatically by the model cast
            $user->email_verified_at = now();
            $user->save();
            $this->command?->info('Admin user created.');

            return;
        }
        if (filled($password)) {
            $user->password = $password;
            $user->save();
            $this->command?->info('Admin password updated from .env.');
        }
    }
}
