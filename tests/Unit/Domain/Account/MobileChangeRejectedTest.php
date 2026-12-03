<?php

declare(strict_types=1);

use App\Domain\Account\MobileChangeRejected;
use App\Domain\DomainException;

it('states that the new number must differ from the current one', function () {
    $exception = MobileChangeRejected::sameAsCurrentNumber();

    expect($exception)->toBeInstanceOf(DomainException::class)
        ->and($exception->getMessage())->toBe('Enter a mobile number that is different from your current one.')
        ->and($exception->replacements())->toBe([]);
});
