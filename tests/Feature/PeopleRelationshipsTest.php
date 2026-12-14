<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Department;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Checks P1 people relationships and user soft deletes from Database > Schema: people.
 */
class PeopleRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verify leader, department, manager, skill, and soft-delete relationships.
     */
    public function test_people_relationships_resolve_and_users_soft_delete(): void
    {
        $department = Department::create(['name' => 'Design']);
        $leader = User::factory()->create(['role' => Role::TeamLeader]);
        $department->leader()->associate($leader)->save();

        $member = User::factory()->create([
            'department_id' => $department->id,
            'manager_id' => $leader->id,
        ]);
        $skill = Skill::create(['name' => 'UI design']);
        $member->skills()->attach($skill);

        self::assertTrue($department->leader->is($leader));
        self::assertTrue($department->users->contains($member));
        self::assertTrue($member->department->is($department));
        self::assertTrue($member->reportsTo->is($leader));
        self::assertTrue($member->skills->contains($skill));
        self::assertTrue($skill->users->contains($member));

        $member->delete();

        $this->assertSoftDeleted($member);
        self::assertNull(User::find($member->id));
        self::assertNotNull(User::withTrashed()->find($member->id));
    }
}
