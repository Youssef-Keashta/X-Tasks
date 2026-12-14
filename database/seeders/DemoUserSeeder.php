<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeds a fake CEO and a small department roster for non-production testing.
 */
class DemoUserSeeder extends Seeder
{
    public const PASSWORD = 'XTasks-Demo-2026';

    /**
     * Upsert the CEO, one leader per department, and two employees per department.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoUserSeeder does not run on production.');

            return;
        }

        $ceo = User::updateOrCreate(['email' => 'ceo@example.test'], [
            'name' => 'Ahmed Samir',
            'password' => self::PASSWORD,
            'role' => Role::Ceo,
        ]);

        foreach (['Design', 'Accounts', 'Content', 'Dev'] as $departmentName) {
            $department = Department::where('name', $departmentName)->firstOrFail();
            $slug = strtolower(str_replace(' ', '-', $departmentName));
            $leader = User::updateOrCreate(['email' => "{$slug}.leader@example.test"], [
                'name' => "{$departmentName} Team Leader",
                'password' => self::PASSWORD,
                'role' => Role::TeamLeader,
                'department_id' => $department->id,
                'manager_id' => $ceo->id,
            ]);

            $department->leader()->associate($leader)->save();

            foreach ([1, 2] as $number) {
                User::updateOrCreate(['email' => "{$slug}.employee{$number}@example.test"], [
                    'name' => "{$departmentName} Employee {$number}",
                    'password' => self::PASSWORD,
                    'role' => Role::Employee,
                    'department_id' => $department->id,
                    'manager_id' => $leader->id,
                ]);
            }
        }
    }
}
