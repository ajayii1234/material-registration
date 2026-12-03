<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'approver@euromega.com'],
            [
                'name' => 'First Approving Manager',
                'department' => 'FINANCE',
                'role' => User::ROLE_APPROVER_1,
                'password' => 'password',
            ],
        );

        User::updateOrCreate(
            ['email' => 'approver2@euromega.com'],
            [
                'name' => 'Second Approving Manager',
                'department' => 'HEAD OPERATION',
                'role' => User::ROLE_APPROVER_2,
                'password' => 'password',
            ],
        );

        User::updateOrCreate(
            ['email' => 'it@euromega.com'],
            [
                'name' => 'IT SAP Officer',
                'department' => 'IT',
                'role' => User::ROLE_IT,
                'password' => 'password',
            ],
        );

        User::updateOrCreate(
            ['email' => 'preparer@euromega.com'],
            [
                'name' => 'Material Preparer',
                'department' => 'SALES',
                'role' => User::ROLE_PREPARER,
                'password' => 'password',
            ],
        );
    }
}
