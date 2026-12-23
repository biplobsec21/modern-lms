<?php

namespace App\Concerns;

use App\Domain\Editing\EditConflict;
use Illuminate\Validation\ValidationException;

/**
 * For a form that edits a record with a change counter (openspec:
 * edit-conflicts). The form sends the counter it loaded as `lock_version`;
 * without it an edit is refused as invalid.
 */
trait CarriesLockVersion
{
    /**
     * @return array<int, string>
     */
    protected function lockVersionRules(bool $required): array
    {
        return [$required ? 'required' : 'nullable', 'integer', 'min:1'];
    }

    /**
     * @return array<string, string>
     */
    protected function lockVersionMessages(): array
    {
        $message = __('This form is out of date. Reload the page and try again.');

        return ['lock_version.required' => $message, 'lock_version.integer' => $message, 'lock_version.min' => $message];
    }

    public function lockVersion(): ?int
    {
        return $this->filled('lock_version') ? $this->integer('lock_version') : null;
    }

    /**
     * Put an edit conflict on the counter's field, so the form stays as the
     * person left it and can offer the choice.
     */
    public static function conflict(EditConflict $conflict): ValidationException
    {
        return ValidationException::withMessages(['lock_version' => __($conflict->getMessage())]);
    }
}
