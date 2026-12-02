<?php

namespace Database\Seeders;

use App\Models\SemesterConfig;
use Illuminate\Database\Seeder;

class SemesterConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SemesterConfig::updateOrCreate(
            ['name' => 'Odd Semester 2026/2027'],
            [
                'start_date' => '2026-08-01',
                'end_date' => '2027-01-31',
            ]
        );
    }
}
