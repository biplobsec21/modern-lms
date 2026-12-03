<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Domain\Users\EmailAddressTaken;
use App\Domain\Users\MobileNumberTaken;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Turns a lost race on a unique index of the users table into the same
 * domain exception the up-front check would have thrown.
 */
trait TranslatesUniqueViolations
{
    /**
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     *
     * @throws MobileNumberTaken
     * @throws EmailAddressTaken
     */
    private function translatingUniqueViolations(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (UniqueConstraintViolationException $exception) {
            if (str_contains($exception->getMessage(), 'users_mobile_unique')) {
                throw MobileNumberTaken::byAnotherAccount();
            }

            if (str_contains($exception->getMessage(), 'users_email_unique')) {
                throw EmailAddressTaken::byAnotherAccount();
            }

            throw $exception;
        }
    }
}
