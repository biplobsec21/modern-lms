<?php

declare(strict_types=1);

namespace App\Actions\Resources;

/**
 * A version that supersedes the current one (RES-05): what changed, and the
 * new edition's details. A new file travels beside this, as an upload.
 */
final readonly class ResourceVersionData
{
    /**
     * @param  string|null  $publishedOn  a date as "Y-m-d"
     * @param  string|null  $identifier  an ISBN or a catalog number
     * @param  string|null  $url  the new address of a link
     * @param  int|null  $lockVersion  the resource's change counter as the form loaded it; null skips the edit-conflict check
     */
    public function __construct(
        public ?string $note,
        public ?string $label = null,
        public ?string $publishedOn = null,
        public ?string $identifier = null,
        public ?string $url = null,
        public ?int $lockVersion = null,
    ) {}
}
