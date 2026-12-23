<?php

namespace App\Data;

use App\Enums\ResourceAvailability;
use App\Enums\ResourceType;
use App\Models\LibraryResource;
use App\Models\ResourceTag;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Collection;

/**
 * The resource library as its list shows it (RES-04): one row per resource,
 * and what the filters offer.
 */
final class ResourceList
{
    /**
     * @param  list<LibraryResource>  $resources
     * @return list<array{
     *     id: string, title: string, type: string, typeLabel: string, author: string|null, language: string|null,
     *     version: int|null, versionLabel: string|null, identifier: string|null, availability: string, availabilityLabel: string
     * }>
     */
    public static function rows(array $resources): array
    {
        (new Collection($resources))->loadMissing('currentVersion.file');
        $languages = (array) config('lms.course_languages');

        return array_map(function (LibraryResource $resource) use ($languages): array {
            $version = $resource->currentVersion;
            $availability = self::availability($resource);

            return [
                'id' => $resource->public_id,
                'title' => $resource->title,
                'type' => $resource->type->value,
                'typeLabel' => (string) __($resource->type->label()),
                'author' => $resource->author,
                'language' => $resource->language === null ? null : (string) ($languages[$resource->language] ?? $resource->language),
                'version' => $version?->number,
                'versionLabel' => $version?->label,
                'identifier' => $version?->identifier,
                'availability' => $availability->value,
                'availabilityLabel' => (string) __($availability->label()),
            ];
        }, $resources);
    }

    public static function availability(LibraryResource $resource): ResourceAvailability
    {
        return ResourceAvailability::of($resource->isArchived(), $resource->currentVersion?->file?->scan_state);
    }

    /**
     * What the filters offer. Tags are the ones a resource of this
     * organization uses.
     *
     * @return array{
     *     types: list<array{value: string, label: string}>, languages: list<array{value: string, label: string}>,
     *     tags: list<string>, availabilities: list<array{value: string, label: string}>
     * }
     */
    public static function options(): array
    {
        $languages = (array) config('lms.course_languages');

        return [
            'types' => array_map(fn (ResourceType $type): array => ['value' => $type->value, 'label' => (string) __($type->label())], ResourceType::cases()),
            'languages' => array_map(fn (string $code): array => ['value' => $code, 'label' => (string) $languages[$code]], array_map(strval(...), array_keys($languages))),
            'tags' => array_values(Tag::query()
                ->whereIn('id', ResourceTag::query()->select('tag_id'))
                ->orderBy('name')
                ->pluck('name')
                ->all()),
            'availabilities' => array_map(
                fn (ResourceAvailability $availability): array => ['value' => $availability->value, 'label' => (string) __($availability->label())],
                ResourceAvailability::cases(),
            ),
        ];
    }
}
