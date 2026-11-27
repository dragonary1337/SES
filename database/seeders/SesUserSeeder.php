<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SesUserSeeder extends Seeder
{
    /**
     * Seed the default switchable accounts: one administrator, one staff member, and one read-only user.
     */
    public function run(): void
    {
        foreach ([
            ['admin', 'System', 'Administrator', 'admin@ses.example.test', 'Admin'],
            ['staff', 'Registrar', 'Staff', 'staff@ses.example.test', 'Staff'],
            ['viewer', 'School', 'Viewer', 'viewer@ses.example.test', 'User'],
        ] as [$username, $firstName, $lastName, $email, $role]) {
            User::query()->firstOrCreate(
                ['username' => $username],
                [
                    'name' => "{$firstName} {$lastName}",
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'password' => Hash::make(Str::random(64)),
                    'role' => $role,
                    'status' => 'Active',
                ],
            );
        }
    }
}
