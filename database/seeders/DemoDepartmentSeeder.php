<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

/**
 * Seeds the four confirmed departments for non-production demo data.
 */
class DemoDepartmentSeeder extends Seeder
{
    /**
     * Add missing demo departments without overwriting existing leaders.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoDepartmentSeeder does not run on production.');

            return;
        }

        foreach (['Design', 'Accounts', 'Content', 'Dev'] as $name) {
            Department::firstOrCreate(['name' => $name]);
        }
    }
}
