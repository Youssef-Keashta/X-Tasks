<?php

namespace App\Enums;

/**
 * Defines the user roles and their permission keys from SRS and API > Roles and permissions.
 */
enum Role: string
{
    case Employee = 'employee';
    case TeamLeader = 'team_leader';
    case Ceo = 'ceo';

    /**
     * Return the permission keys assigned to this role by SRS and API > Roles and permissions.
     *
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Employee => [
                Permission::TasksCreate,
                Permission::TasksAssign,
                Permission::TasksUpdateOwn,
                Permission::StagesComplete,
                Permission::TeamView,
            ],
            self::TeamLeader => [
                Permission::TasksCreate,
                Permission::TasksAssign,
                Permission::TasksUpdateTeam,
                Permission::TasksApprove,
                Permission::TasksReopen,
                Permission::StagesCreate,
                Permission::StagesComplete,
                Permission::TeamView,
                Permission::OverviewView,
            ],
            self::Ceo => [
                Permission::TasksCreate,
                Permission::TasksAssign,
                Permission::TasksUpdateAll,
                Permission::TasksApprove,
                Permission::TasksReopen,
                Permission::StagesCreate,
                Permission::StagesComplete,
                Permission::TeamView,
                Permission::OverviewView,
                Permission::UsersManage,
            ],
        };
    }
}
