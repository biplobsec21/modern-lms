<?php

namespace App\Http\Requests\Users;

use App\Enums\TeamRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateUserRoleRequest extends TeamUserRequest
{
    protected function ability(): string
    {
        return 'updateRole';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => ['bail', 'required', 'string', Rule::enum(TeamRole::class)->only($this->assignableRoles())],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.enum' => __('Choose a role you are allowed to assign.'),
        ];
    }

    public function role(): TeamRole
    {
        return TeamRole::from($this->string('role')->toString());
    }
}
