<?php

namespace App\Http\Requests\Organizations;

use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Rules\GrantableRole;
use App\Rules\InvitableMobile;
use App\Rules\Mobile;
use App\Support\Access\MemberRoles;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CreateInvitationRequest extends FormRequest
{
    /**
     * Authorize before validating, so the role lookup never answers someone
     * who may not invite.
     */
    public function authorize(): bool
    {
        return Gate::allows('inviteMember', $this->organization());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $actor = $this->user();

        abort_if(! $actor instanceof User, 403);

        return [
            'mobile' => ['bail', 'required', 'string', 'max:30', new Mobile, new InvitableMobile($this->organization())],
            'role' => ['bail', 'required', 'string', new GrantableRole($actor, $this->organization())],
        ];
    }

    public function organization(): Organization
    {
        $organization = $this->route('organization');

        abort_if(! $organization instanceof Organization, 404);

        return $organization;
    }

    /**
     * The account named by the validated `mobile` field.
     */
    public function invitee(): User
    {
        $invitee = User::findByMobile((string) $this->validated('mobile'));

        abort_if($invitee === null, 404);

        return $invitee;
    }

    /**
     * The role named by the validated `role` field.
     */
    public function role(): Role
    {
        $role = app(MemberRoles::class)->find($this->organization(), (string) $this->validated('role'));

        abort_if($role === null, 404);

        return $role;
    }
}
