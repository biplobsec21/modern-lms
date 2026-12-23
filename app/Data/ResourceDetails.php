<?php

namespace App\Data;

use App\Enums\ScanState;
use App\Models\LibraryResource;
use App\Models\Organization;
use App\Models\ResourceVersion;
use App\Models\Tag;
use App\Support\Files\FileUrls;

/**
 * A library resource as its own page and its forms see it (RES-02, RES-05):
 * its details, its current version and its history, newest first.
 *
 * A file is offered for download only while it is clean, through an
 * expiring signed link (RES-07, RES-09). Whoever is shown this page may
 * view the library, which is what the download asks for.
 */
final class ResourceDetails
{
    /**
     * @return array<string, mixed>
     */
    public static function from(LibraryResource $resource, Organization $organization): array
    {
        $resource->loadMissing(['versions.file', 'versions.creator', 'tags', 'adder']);
        $languages = (array) config('lms.course_languages');
        $urls = app(FileUrls::class);
        $availability = ResourceList::availability($resource);

        return [
            'id' => $resource->public_id,
            'kind' => $resource->kind->value,
            'kindLabel' => (string) __($resource->kind->label()),
            'type' => $resource->type->value,
            'typeLabel' => (string) __($resource->type->label()),
            'title' => $resource->title,
            'author' => $resource->author,
            'description' => $resource->description,
            'language' => $resource->language === null ? null : [
                'code' => $resource->language,
                'label' => (string) ($languages[$resource->language] ?? $resource->language),
            ],
            'audience' => $resource->audience,
            'rightsNote' => $resource->rights_note,
            'tags' => array_values($resource->tags->map(fn (Tag $tag): string => $tag->name)->all()),
            'availability' => $availability->value,
            'availabilityLabel' => (string) __($availability->label()),
            'archived' => $resource->isArchived(),
            'addedBy' => $resource->adder?->name,
            'addedAt' => $resource->created_at?->toIso8601String(),
            'versions' => array_values($resource->versions
                ->map(fn (ResourceVersion $version): array => self::version($version, $resource, $organization, $urls))
                ->all()),
            // For the forms: the counter they must send back, and when the
            // resource last changed (openspec: edit-conflicts).
            'lockVersion' => $resource->lock_version,
            'changedAt' => $resource->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array{
     *     number: int, current: bool, label: string|null, publishedOn: string|null, identifier: string|null, note: string|null,
     *     addedBy: string|null, addedAt: string|null, url: string|null,
     *     file: array{name: string, size: int, extension: string, state: string, downloadUrl: string|null}|null
     * }
     */
    private static function version(ResourceVersion $version, LibraryResource $resource, Organization $organization, FileUrls $urls): array
    {
        $file = $version->file;

        return [
            'number' => $version->number,
            'current' => $version->id === $resource->current_version_id,
            'label' => $version->label,
            'publishedOn' => $version->published_on?->toDateString(),
            'identifier' => $version->identifier,
            'note' => $version->note,
            'addedBy' => $version->creator?->name,
            'addedAt' => $version->created_at?->toIso8601String(),
            'url' => $version->url,
            'file' => $version->file_name === null ? null : [
                'name' => $version->file_name,
                'size' => (int) $version->file_size,
                'extension' => (string) $version->file_extension,
                // "clean", "checking", "infected" or "rejected"; a file whose record is gone reads as rejected.
                'state' => match ($file?->scan_state) {
                    ScanState::Clean => 'clean',
                    ScanState::Pending => 'checking',
                    ScanState::Infected => 'infected',
                    default => 'rejected',
                },
                'downloadUrl' => $file !== null && $file->isDownloadable() ? $urls->download($organization, $file) : null,
            ],
        ];
    }
}
