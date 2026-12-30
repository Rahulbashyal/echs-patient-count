<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::query()->exists()) {
            return;
        }

        $adminPassword = (string) env('SEED_ADMIN_PASSWORD', 'admin123');
        $staffPassword = (string) env('SEED_STAFF_PASSWORD', 'staff123');

        User::create([
            'name' => 'Clinic Admin',
            'username' => 'admin',
            'password' => Hash::make($adminPassword),
            'role' => User::ROLE_ADMIN,
            'department' => null,
            'designation' => 'Administrator',
            'active' => true,
            'sort_order' => 0,
        ]);

        $staff = [
            ['Devendra Acharya', 'medical1', 'medical', 'Medical Officer'],
            ['Nandita Gurung', 'medical2', 'medical', 'Medical Officer'],
            ['Kush Nepali', 'medical3', 'medical', 'Medical Officer'],
            ['Ashma G.C', 'dental1', 'dental', 'Dental Officer'],
            ['Prithivi Adhikari', 'dental2', 'dental', 'Dental Officer'],
            ['Lab', 'lab1', 'lab', 'Lab Officer'],
            ['Urmila Sharma', 'physio1', 'physio', 'Physiotherapist'],
            ['Pradeep Thapa', 'pharmacy1', 'pharmacy', 'Pharmacist'],
        ];

        foreach ($staff as $index => [$name, $username, $department, $designation]) {
            User::create([
                'name' => $name,
                'username' => $username,
                'password' => Hash::make($staffPassword),
                'role' => User::ROLE_STAFF,
                'department' => $department,
                'designation' => $designation,
                'active' => true,
                'sort_order' => $index + 1,
            ]);
        }
    }
}
