<?php

namespace App\Http\Requests\Organizations;

use App\Models\Invitation;
use App\Rules\ValidInvitation;
use App\Support\Tenancy\InvitationCodes;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RespondToInvitationRequest extends FormRequest
{
    private ?Invitation $invitation = null;

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'invitation' => ['required', new ValidInvitation($this->user())],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        $this->invitation = app(InvitationCodes::class)->find($this->route('code'));

        return array_merge(parent::validationData(), [
            'invitation' => $this->invitation,
        ]);
    }

    /**
     * The invitation named by the code in the address, after validation.
     */
    public function invitation(): Invitation
    {
        return $this->invitation ?? abort(404);
    }
}
