<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Coordinates local demo data; never creates demo records in production.
 *
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    /**
     * Seed demo records only outside production, matching the separate demo workflow in Database > Reference data.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoSeeder does not run on production.');

            return;
        }

        $this->call([
            DemoDepartmentSeeder::class,
            DemoSkillSeeder::class,
            DemoUserSeeder::class,
        ]);
    }
}
