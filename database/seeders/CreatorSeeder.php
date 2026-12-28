<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class CreatorSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('CREATOR_EMAIL');
        $password = env('CREATOR_PASSWORD');

        if (! is_string($email) || $email === '' || ! is_string($password) || strlen($password) < 12) {
            throw new RuntimeException(
                'Set CREATOR_EMAIL and a CREATOR_PASSWORD of at least 12 characters before seeding.'
            );
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('CREATOR_NAME', 'FlipPlay Creator'),
                'password' => Hash::make($password),
                'role' => 'creator',
            ],
        );
    }
}
