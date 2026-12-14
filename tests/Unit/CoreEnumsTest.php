<?php

namespace Tests\Unit;

use App\Enums\ActivityType;
use App\Enums\DeliverableKind;
use App\Enums\DeliverableState;
use App\Enums\HeadsUpDays;
use App\Enums\LoadState;
use App\Enums\NotificationType;
use App\Enums\Permission;
use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\StageStatus;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checks backed enum values and role permissions against SRS and API > Enums and Roles and permissions.
 */
class CoreEnumsTest extends TestCase
{
    /**
     * Verify each backed enum contains exactly the SRS values.
     *
     * @param  class-string<\BackedEnum>  $enumClass
     * @param  list<string|int>  $expected
     */
    #[DataProvider('srsEnumValues')]
    public function test_enum_values_match_the_srs(string $enumClass, array $expected): void
    {
        $actual = [];

        foreach ($enumClass::cases() as $case) {
            $actual[] = $case->value;
        }

        self::assertSame($expected, $actual);
    }

    /**
     * Verify each role maps to its approved permission keys.
     *
     * @param  list<string>  $expected
     */
    #[DataProvider('rolePermissions')]
    public function test_roles_map_to_expected_permission_keys(Role $role, array $expected): void
    {
        $actual = [];

        foreach ($role->permissions() as $permission) {
            $actual[] = $permission->value;
        }

        self::assertSame($expected, $actual);
    }

    /**
     * Provide all backed enum values defined by SRS and API > Enums and its notification table.
     *
     * @return array<string, array{class-string<\BackedEnum>, list<string|int>}>
     */
    public static function srsEnumValues(): array
    {
        return [
            'Role' => [Role::class, ['employee', 'team_leader', 'ceo']],
            'TaskType' => [TaskType::class, ['single', 'staged']],
            'TaskStatus' => [TaskStatus::class, ['todo', 'in_progress', 'review', 'done']],
            'Priority' => [Priority::class, ['urgent', 'high', 'medium', 'low']],
            'StageStatus' => [StageStatus::class, ['waiting', 'up_next', 'in_progress', 'done']],
            'LoadState' => [LoadState::class, ['available', 'busy', 'full', 'out_of_office']],
            'DeliverableKind' => [DeliverableKind::class, ['file', 'link']],
            'DeliverableState' => [DeliverableState::class, ['waiting', 'in_progress', 'ready']],
            'HeadsUpDays' => [HeadsUpDays::class, [1, 2, 7]],
            'ActivityType' => [ActivityType::class, [
                'created', 'status_changed', 'assignee_changed', 'dates_changed', 'submitted',
                'approved', 'changes_requested', 'reopened', 'attachment_added', 'subtask_added',
                'subtask_done', 'stage_started', 'stage_done', 'stage_reopened',
            ]],
            'NotificationType' => [NotificationType::class, [
                'task_assigned', 'task_comment', 'task_status_changed', 'review_requested',
                'task_approved', 'changes_requested', 'task_reopened', 'task_due_soon',
                'task_overdue', 'stage_heads_up', 'stage_started', 'stage_reopened',
            ]],
            'Permission' => [Permission::class, [
                'tasks.create', 'tasks.assign', 'tasks.update.own', 'tasks.update.team',
                'tasks.update.all', 'tasks.approve', 'tasks.reopen', 'stages.create',
                'stages.complete', 'team.view', 'overview.view', 'users.manage',
            ]],
        ];
    }

    /**
     * Provide the approved permission-key matrix for each role.
     *
     * @return array<string, array{Role, list<string>}>
     */
    public static function rolePermissions(): array
    {
        return [
            'employee' => [Role::Employee, [
                'tasks.create', 'tasks.assign', 'tasks.update.own', 'stages.complete', 'team.view',
            ]],
            'team leader' => [Role::TeamLeader, [
                'tasks.create', 'tasks.assign', 'tasks.update.team', 'tasks.approve', 'tasks.reopen',
                'stages.create', 'stages.complete', 'team.view', 'overview.view',
            ]],
            'CEO' => [Role::Ceo, [
                'tasks.create', 'tasks.assign', 'tasks.update.all', 'tasks.approve', 'tasks.reopen',
                'stages.create', 'stages.complete', 'team.view', 'overview.view', 'users.manage',
            ]],
        ];
    }
}
