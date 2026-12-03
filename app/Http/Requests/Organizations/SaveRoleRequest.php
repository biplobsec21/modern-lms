<?php

namespace App\Http\Requests\Organizations;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A custom role's name and permissions (ROL-03). Whether the actor may hand
 * out each permission is the Action's check (ROL-06).
 */
class SaveRoleRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::enum(Permission::class)],
        ];
    }

    public function roleName(): string
    {
        return $this->string('name')->squish()->toString();
    }

    /**
     * @return list<Permission>
     */
    public function rolePermissions(): array
    {
        /** @var list<string> $keys */
        $keys = $this->validated('permissions', []);

        return array_map(fn (string $key) => Permission::from($key), $keys);
    }
}
