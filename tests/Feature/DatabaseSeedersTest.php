<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Department;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDepartmentSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\DemoSkillSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Checks P1.5 reference and demo seeder behavior from Database > Reference data.
 */
class DatabaseSeedersTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verify the default seeder creates reference and demo data idempotently outside production.
     */
    public function test_default_seeder_creates_all_phase_one_data_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        self::assertSame([4, 13, 6], [Department::count(), User::count(), Skill::count()]);
        self::assertSame(Role::Ceo, User::where('email', 'ceo@example.test')->firstOrFail()->role);
    }

    /**
     * Verify the non-production roster, department leaders, managers, skills, and repeat-run counts.
     */
    public function test_demo_seeder_is_idempotent_and_links_roster(): void
    {
        $this->seed(DemoSeeder::class);
        $counts = [Department::count(), User::count(), Skill::count()];
        $this->seed(DemoSeeder::class);

        self::assertSame($counts, [Department::count(), User::count(), Skill::count()]);
        self::assertSame([4, 13, 6], $counts);

        $ceo = User::where('role', Role::Ceo)->firstOrFail();
        self::assertSame('ceo@example.test', $ceo->email);
        self::assertTrue(Hash::check(DemoUserSeeder::PASSWORD, $ceo->password));

        foreach (Department::with('leader', 'users')->get() as $department) {
            self::assertSame(Role::TeamLeader, $department->leader->role);
            self::assertSame($ceo->id, $department->leader->manager_id);
            self::assertCount(3, $department->users);
            self::assertSame([$department->leader->id], $department->users
                ->where('role', Role::Employee)
                ->pluck('manager_id')
                ->unique()
                ->values()
                ->all());
        }
    }

    /**
     * Verify the demo seeder skips production before creating any records.
     */
    public function test_demo_seeders_skip_production(): void
    {
        $this->app['env'] = 'production';

        app(DatabaseSeeder::class)->run();
        app(DemoDepartmentSeeder::class)->run();
        app(DemoSkillSeeder::class)->run();
        app(DemoUserSeeder::class)->run();

        self::assertSame(0, Department::count());
        self::assertSame(0, Skill::count());
        self::assertSame(0, User::count());
    }
}
