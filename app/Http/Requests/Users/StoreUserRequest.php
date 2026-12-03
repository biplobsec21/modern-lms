<?php

namespace App\Http\Requests\Users;

use App\Actions\Users\CreateUserData;
use App\Domain\Identity\MobileNumber;
use App\Domain\Invitations\CannotInvite;
use App\Models\Organization;
use App\Models\User;
use App\Rules\Mobile;
use App\Support\Invitations\Invitees;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class StoreUserRequest extends OrganizationUserRequest
{
    protected function ability(): string
    {
        return 'create';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['bail', 'required', 'string', 'max:30', new Mobile, $this->unusedMobile()],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'role' => ['bail', 'required', 'string', $this->grantableRole()],
            'password' => ['required', 'string', Password::defaults()],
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
            'email.unique' => __('This email address already belongs to an account.'),
        ];
    }

    public function toData(): CreateUserData
    {
        return new CreateUserData(
            name: $this->string('name')->squish()->toString(),
            mobile: MobileNumber::parse($this->string('mobile')->toString(), config()->string('lms.phone_region')),
            role: $this->role(),
            temporaryPassword: $this->string('password')->toString(),
            email: $this->filled('email') ? $this->string('email')->toString() : null,
        );
    }

    /**
     * The number, in its stored form, must not belong to any account.
     *
     * @return Closure(string, mixed, Closure(string): mixed): void
     */
    private function unusedMobile(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $mobile = Mobile::normalize($value);

            if ($mobile !== null && User::query()->where('mobile', $mobile)->exists()) {
                $fail(__('This mobile number already belongs to an account.'));
                $this->offerInvitation();
            }
        };
    }

    /**
     * When the number already has an account, let the form offer to invite
     * that account instead (ACC-04): only to someone who may send
     * invitations, and only when the account could be invited here. The
     * invitation itself goes through the invitation route and its rules.
     */
    public function offerInvitation(): void
    {
        $organization = $this->route('organization');
        $mobile = Mobile::normalize($this->input('mobile'));

        if (! $organization instanceof Organization || $mobile === null || ! Gate::allows('inviteMember', $organization)) {
            return;
        }

        try {
            app(Invitees::class)->assertInvitable($organization, User::findByMobile($mobile));
        } catch (CannotInvite) {
            return;
        }

        Inertia::flash('existingAccount', ['mobile' => $mobile]);
    }
}
