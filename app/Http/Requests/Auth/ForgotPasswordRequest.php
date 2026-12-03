<?php

namespace App\Http\Requests\Auth;

use App\Domain\Identity\MobileNumber;
use App\Rules\Mobile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Only the format is checked. Whether the number has an account is never
     * reported back.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mobile' => ['bail', 'required', 'string', 'max:30', new Mobile],
        ];
    }

    public function mobile(): MobileNumber
    {
        return MobileNumber::parse($this->string('mobile')->toString(), config()->string('lms.phone_region'));
    }
}
