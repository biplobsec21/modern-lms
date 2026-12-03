<?php

namespace App\Enums;

enum TeamPermission: string
{
    case UpdateTeam = 'team:update';
    case DeleteTeam = 'team:delete';

    case AddMember = 'member:add';
    case UpdateMember = 'member:update';
    case RemoveMember = 'member:remove';

    case CreateInvitation = 'invitation:create';
    case CancelInvitation = 'invitation:cancel';

    case ViewUsers = 'user:view';
    case CreateUser = 'user:create';
    case UpdateUserRole = 'user:update-role';
    case ResetUserPassword = 'user:reset-password';
    case UpdateUserMobile = 'user:update-mobile';
}
