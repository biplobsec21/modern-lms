<?php

namespace App\Http\Requests\Users;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The role comes from the address, bound among this organization's roles.
 */
class RevokeUserRoleRequest extends OrganizationUserRequest
{
    protected function ability(): string
    {
        return 'manageRoles';
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }
}
