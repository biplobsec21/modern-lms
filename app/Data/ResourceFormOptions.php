<?php

namespace App\Data;

use App\Domain\Courses\CourseRules;
use App\Domain\Files\FilePurpose;
use App\Domain\Resources\ResourceRules;

/**
 * What the resource forms offer and allow (RES-02, RES-06): the languages,
 * the accepted files and the length limits, so the page states the same
 * limits the server enforces.
 */
final class ResourceFormOptions
{
    /**
     * @return array{
     *     languages: list<array{value: string, label: string}>,
     *     file: array{maxBytes: int, typesLabel: string, extensions: list<string>},
     *     limits: array<string, int>
     * }
     */
    public static function all(): array
    {
        $languages = (array) config('lms.course_languages');
        $purpose = FilePurpose::Resource;

        return [
            'languages' => array_map(fn (string $code): array => ['value' => $code, 'label' => (string) $languages[$code]], array_map(strval(...), array_keys($languages))),
            'file' => [
                'maxBytes' => $purpose->maxBytes(),
                'typesLabel' => $purpose->typesLabel(),
                'extensions' => array_map(strval(...), array_keys($purpose->allowedTypes())),
            ],
            'limits' => [
                'title' => ResourceRules::MAX_TITLE,
                'author' => ResourceRules::MAX_AUTHOR,
                'description' => ResourceRules::MAX_DESCRIPTION,
                'audience' => ResourceRules::MAX_AUDIENCE,
                'rightsNote' => ResourceRules::MAX_RIGHTS_NOTE,
                'label' => ResourceRules::MAX_LABEL,
                'identifier' => ResourceRules::MAX_IDENTIFIER,
                'url' => ResourceRules::MAX_ADDRESS,
                'note' => ResourceRules::MAX_NOTE,
                'tags' => CourseRules::MAX_TAGS,
                'tagLength' => CourseRules::MAX_TAG_LENGTH,
            ],
        ];
    }
}
