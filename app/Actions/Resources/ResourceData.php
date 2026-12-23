<?php

declare(strict_types=1);

namespace App\Actions\Resources;

/**
 * The details of a library resource as a form sends them (RES-02), with the
 * details of its current version. The file of a file resource travels
 * beside this, as an upload.
 */
final readonly class ResourceData
{
    /**
     * @param  list<string>  $tags
     * @param  string|null  $publishedOn  a date as "Y-m-d"
     * @param  string|null  $identifier  an ISBN or a catalog number
     * @param  string|null  $url  the address of a link; read only when the resource is added
     * @param  int|null  $lockVersion  the resource's change counter as the form loaded it; null skips the edit-conflict check
     */
    public function __construct(
        public string $title,
        public ?string $author = null,
        public ?string $description = null,
        public ?string $language = null,
        public ?string $audience = null,
        public ?string $rightsNote = null,
        public array $tags = [],
        public ?string $label = null,
        public ?string $publishedOn = null,
        public ?string $identifier = null,
        public ?string $url = null,
        public ?int $lockVersion = null,
    ) {}
}
