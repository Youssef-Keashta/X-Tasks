<?php

namespace App\Enums;

/**
 * Defines policy permission keys from SRS and API > Roles and permissions.
 */
enum Permission: string
{
    case TasksCreate = 'tasks.create';
    case TasksAssign = 'tasks.assign';
    case TasksUpdateOwn = 'tasks.update.own';
    case TasksUpdateTeam = 'tasks.update.team';
    case TasksUpdateAll = 'tasks.update.all';
    case TasksApprove = 'tasks.approve';
    case TasksReopen = 'tasks.reopen';
    case StagesCreate = 'stages.create';
    case StagesComplete = 'stages.complete';
    case TeamView = 'team.view';
    case OverviewView = 'overview.view';
    case UsersManage = 'users.manage';
}
