<?php

namespace App\Http\Requests\Users;

use Illuminate\Contracts\Validation\ValidationRule;

class GrantUserRoleRequest extends OrganizationUserRequest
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
        return [
            'role' => ['bail', 'required', 'string', $this->grantableRole()],
        ];
    }
}
