<?php

namespace Database\Seeders;

use App\Enums\StaffRole;
use App\Enums\StaffStatus;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample staff accounts. Password for all: "password" — CHANGE before going live.
 */
class StaffSeeder extends Seeder
{
    public function run(): void
    {
        $staff = [
            ['Admin (sample)', 'admin@example.com', StaffRole::Admin, StaffStatus::Active, now()->setTime(9, 0)],
            ['Hamza (sample staff)', 'hamza@example.com', StaffRole::Manager, StaffStatus::Active, now()->setTime(8, 0)],
            ['Areeba (sample staff)', 'areeba@example.com', StaffRole::Production, StaffStatus::Active, now()->subDay()->setTime(17, 0)],
            ['Support desk (sample)', 'support@example.com', StaffRole::Support, StaffStatus::Invited, null],
        ];

        foreach ($staff as [$name, $email, $role, $status, $lastActive]) {
            $user = new User(['name' => $name, 'email' => $email, 'password' => 'password']);
            $user->role = $role;
            $user->staff_status = $status;
            $user->last_active_at = $lastActive;
            $user->email_verified_at = now();
            $user->save();
        }
    }
}
