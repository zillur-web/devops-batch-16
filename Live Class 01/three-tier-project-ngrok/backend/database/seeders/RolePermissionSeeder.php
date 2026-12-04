<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'manage_questions',
            'manage_subjects',
            'manage_syllabus',
            'create_exams',
            'manage_packages',
            'view_payments',
            'view_students',
            'view_results',
            'manage_proctoring_rules',
            'view_reports',
            'manage_settings',
            'manage_roles',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        $superAdmin = Role::findOrCreate('super_admin');
        $admin = Role::findOrCreate('admin');
        $teacher = Role::findOrCreate('teacher');
        Role::findOrCreate('student');

        $superAdmin->syncPermissions(Permission::all());

        $admin->syncPermissions([
            'manage_questions',
            'manage_subjects',
            'manage_syllabus',
            'create_exams',
            'manage_packages',
            'view_payments',
            'view_students',
            'view_results',
            'manage_proctoring_rules',
            'view_reports',
            'manage_settings',
        ]);

        $teacher->syncPermissions([
            'manage_questions',
            'manage_subjects',
            'manage_syllabus',
            'create_exams',
            'view_results',
            'view_reports',
        ]);
    }
}
