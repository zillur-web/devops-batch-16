<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::query()->updateOrCreate(
            ['email' => 'admin@studyaid.test'],
            [
                'name' => 'Super Admin',
                'phone' => '01700000001',
                'password' => 'password',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $superAdmin->syncRoles(['super_admin']);

        $admin = User::query()->updateOrCreate(
            ['email' => 'manager@studyaid.test'],
            [
                'name' => 'Admin Manager',
                'phone' => '01700000002',
                'password' => 'password',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles(['admin']);

        $teacher = User::query()->updateOrCreate(
            ['email' => 'teacher@studyaid.test'],
            [
                'name' => 'Question Manager',
                'phone' => '01700000003',
                'password' => 'password',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $teacher->syncRoles(['teacher']);

        $student = User::query()->updateOrCreate(
            ['email' => 'student@studyaid.test'],
            [
                'name' => 'Demo Student',
                'phone' => '01700000004',
                'password' => 'password',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $student->syncRoles(['student']);
    }
}
