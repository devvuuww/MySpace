<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ITD Admin
        User::updateOrCreate(
            ['email' => env('SEED_ITD_ADMIN_EMAIL', 'itd.admin@uph.edu')],
            [
                'name' => 'Sarah Wijaya',
                'role' => 'itd_admin',
                'npm_nik' => 'ITD-01081',
                'faculty_unit' => 'IT Systems Core',
                'phone' => '+62 811-1234-5678',
                'email_verified_at' => now('Asia/Jakarta'),
                'profile_completed_at' => now('Asia/Jakarta'),
                'password' => Hash::make('password'),
            ]
        );

        // GA Staff
        User::updateOrCreate(
            ['email' => env('SEED_GA_EMAIL', 'ga.staff@uph.edu')],
            [
                'name' => 'Budi Hendrawan',
                'role' => 'ga_staff',
                'npm_nik' => 'GA-02055',
                'faculty_unit' => 'General Affairs Ops',
                'phone' => '+62 812-2345-6789',
                'email_verified_at' => now('Asia/Jakarta'),
                'profile_completed_at' => now('Asia/Jakarta'),
                'password' => Hash::make('password'),
            ]
        );

        // Sample Requester (matches design screenshot)
        User::updateOrCreate(
            ['email' => 'jk45@student.uph.edu'],
            [
                'name' => 'Jonathan Kevin',
                'role' => 'requester',
                'npm_nik' => '03081200045',
                'faculty_unit' => 'Faculty of Computer Science',
                'phone' => '+62 812-9876-5432',
                'email_verified_at' => now('Asia/Jakarta'),
                'profile_completed_at' => now('Asia/Jakarta'),
                'password' => Hash::make('password'),
            ]
        );
    }
}
