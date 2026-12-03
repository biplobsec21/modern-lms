<?php

namespace App\Enums;

enum OrganizationPermission: string
{
    case UpdateOrganization = 'organization:update';

    case UpdateMember = 'member:update';
    case RemoveMember = 'member:remove';

    case CreateInvitation = 'invitation:create';
    case CancelInvitation = 'invitation:cancel';

    case ViewUsers = 'user:view';
    case CreateUser = 'user:create';
    case UpdateUserRole = 'user:update-role';
    case ResetUserPassword = 'user:reset-password';
    case UpdateUserMobile = 'user:update-mobile';

    case ViewAudit = 'audit:view';
    case ExportAudit = 'audit:export';
}
