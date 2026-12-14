<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;

/**
 * Seeds the requested starter skills for non-production demo data.
 */
class DemoSkillSeeder extends Seeder
{
    /**
     * Add missing demo skills without overwriting existing records.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoSkillSeeder does not run on production.');

            return;
        }

        foreach (['Laravel', 'Flutter', 'UI/UX', 'Social Media', 'Copywriting', 'Video Editing'] as $name) {
            Skill::firstOrCreate(['name' => $name]);
        }
    }
}
