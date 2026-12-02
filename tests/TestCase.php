<?php

namespace Tests;

use App\Models\FacultyUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.connections.mysql.database') === 'myspace_v2_test') {
            config(['database.connections.mysql.database' => 'myspace_v2']);
            \Illuminate\Support\Facades\DB::purge('mysql');
        }

        if (in_array(DatabaseTransactions::class, class_uses_recursive($this), true)) {
            try {
                User::where('is_active', false)->update(['is_active' => true]);

                $facultyId = FacultyUnit::orderBy('id')->value('id') ?? 1;

                if (User::where('role', User::REQUESTER)->where('is_profile_complete', true)->count() < 2) {
                    User::firstOrCreate(
                        ['email' => 'test.requester.1@student.uph.edu'],
                        [
                            'name' => 'Test Requester One',
                            'role' => User::REQUESTER,
                            'npm_nik' => '01081250901',
                            'faculty_unit_id' => $facultyId,
                            'phone' => '081200009901',
                            'is_profile_complete' => true,
                        ]
                    );
                    User::firstOrCreate(
                        ['email' => 'test.requester.2@student.uph.edu'],
                        [
                            'name' => 'Test Requester Two',
                            'role' => User::REQUESTER,
                            'npm_nik' => '01081250902',
                            'faculty_unit_id' => $facultyId,
                            'phone' => '081200009902',
                            'is_profile_complete' => true,
                        ]
                    );
                }

                if (User::where('role', User::GA_STAFF)->where('is_profile_complete', true)->count() < 1) {
                    User::firstOrCreate(
                        ['email' => 'test.gastaff.1@uph.edu'],
                        [
                            'name' => 'Test GA Staff One',
                            'role' => User::GA_STAFF,
                            'npm_nik' => '01081250903',
                            'faculty_unit_id' => $facultyId,
                            'phone' => '081200009903',
                            'is_profile_complete' => true,
                        ]
                    );
                }
            } catch (\Throwable $e) {
                // Allow non-DB component tests to run if MySQL is offline.
            }
        }
    }
}
