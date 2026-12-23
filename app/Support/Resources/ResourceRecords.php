<?php

declare(strict_types=1);

namespace App\Support\Resources;

use App\Actions\Resources\ResourceData;
use App\Domain\Resources\InvalidResource;
use App\Domain\Resources\ResourceRules;
use App\Enums\ResourceKind;
use App\Models\LibraryResource;
use App\Models\MediaFile;
use App\Models\ResourceTag;
use App\Models\ResourceVersion;
use App\Support\Tags\TagNames;
use Illuminate\Support\Str;

/**
 * The checks and writes shared by the Actions of the resource library
 * (RES-02, RES-05). Runs inside the calling Action's transaction, with the
 * organization selected; the Action records the audit entry.
 */
final class ResourceRecords
{
    /** Snapshot keys whose values are lists of names: audited as added and removed. */
    public const array LISTS = ['tags'];

    /** Snapshot keys audited only as "changed", never with their text. */
    public const array LONG = ['description', 'rights_note'];

    /**
     * The resource as it is now, locked until the transaction ends, so two
     * changes of one resource take their turn.
     */
    public static function lock(LibraryResource $resource): LibraryResource
    {
        return LibraryResource::query()->lockForUpdate()->findOrFail($resource->id);
    }

    /**
     * One line of text: trimmed, inner spacing collapsed, empty as null.
     */
    public static function line(?string $value): ?string
    {
        $value = Str::squish((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * Text of several lines: trimmed, empty as null.
     */
    public static function text(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * The checked details of a resource, ready to be saved.
     *
     * @return array{title: string, author: string|null, description: string|null, language: string|null, audience: string|null, rights_note: string|null}
     *
     * @throws InvalidResource
     */
    public static function details(ResourceKind $kind, ResourceData $data): array
    {
        $details = [
            'title' => (string) self::line($data->title),
            'author' => self::line($data->author),
            'description' => self::text($data->description),
            'language' => self::line($data->language),
            'audience' => self::line($data->audience),
            'rights_note' => self::text($data->rightsNote),
        ];

        ResourceRules::details(
            $kind,
            $details['title'],
            $details['author'],
            $details['description'],
            $details['language'],
            array_map(strval(...), array_keys((array) config('lms.course_languages'))),
            $details['audience'],
            $details['rights_note'],
            array_values(array_filter(array_map(fn (string $tag): string => Str::squish($tag), $data->tags), fn (string $tag): bool => $tag !== '')),
        );

        return $details;
    }

    /**
     * The checked label, date and number of a version, ready to be saved.
     *
     * @return array{label: string|null, published_on: string|null, identifier: string|null}
     *
     * @throws InvalidResource
     */
    public static function edition(ResourceKind $kind, ?string $label, ?string $publishedOn, ?string $identifier, ?string $address): array
    {
        $edition = [
            'label' => self::line($label),
            'published_on' => self::line($publishedOn),
            'identifier' => self::line($identifier),
        ];

        ResourceRules::version($kind, $edition['label'], $edition['published_on'], $edition['identifier'], $address);

        return $edition;
    }

    /**
     * @param  list<string>  $labels
     */
    public static function syncTags(LibraryResource $resource, array $labels): void
    {
        $ids = TagNames::resolve($labels);
        $existing = ResourceTag::query()->where('resource_id', $resource->id)->get();

        foreach ($existing as $link) {
            if (! in_array($link->tag_id, $ids, true)) {
                $link->delete();
            }
        }

        $held = $existing->pluck('tag_id')->all();

        foreach ($ids as $id) {
            if (! in_array($id, $held, true)) {
                ResourceTag::query()->create(['resource_id' => $resource->id, 'tag_id' => $id]);
            }
        }
    }

    /**
     * A file a version refers to is in use: the cleanup keeps it.
     */
    public static function keep(MediaFile $file): void
    {
        $file->forceFill(['attached_at' => now()])->save();
    }

    /**
     * Everything of the resource that an audit entry compares.
     *
     * @return array<string, mixed>
     */
    public static function snapshot(LibraryResource $resource): array
    {
        $resource->unsetRelations();
        $version = $resource->currentVersion;

        return [
            'title' => $resource->title,
            'kind' => $resource->kind->value,
            'author' => $resource->author,
            'language' => $resource->language,
            'audience' => $resource->audience,
            'description' => (string) $resource->description,
            'rights_note' => (string) $resource->rights_note,
            'tags' => array_values($resource->tags->pluck('name')->all()),
            ...self::versionSnapshot($version),
        ];
    }

    /**
     * @return array{version: int|null, version_label: string|null, published_on: string|null, catalog_number: string|null, file: string|null, address: string|null}
     */
    public static function versionSnapshot(?ResourceVersion $version): array
    {
        return [
            'version' => $version?->number,
            'version_label' => $version?->label,
            'published_on' => $version?->published_on?->toDateString(),
            'catalog_number' => $version?->identifier,
            'file' => $version?->file_name,
            'address' => $version?->url,
        ];
    }
}
