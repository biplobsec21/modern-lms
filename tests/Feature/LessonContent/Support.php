<?php

declare(strict_types=1);

use App\Domain\Files\FilePurpose;
use App\Models\Lesson;
use App\Models\LessonImage;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FileSamples;

require_once __DIR__.'/../CourseOutline/Support.php';

/**
 * A lesson image file of the organization, with real bytes on the faked
 * disk. State is a MediaFile factory state: clean, pending, infected or
 * rejected.
 *
 * @param  array<string, mixed>  $attributes
 */
function lessonImageFile(Organization $organization, ?User $uploader = null, string $state = 'clean', array $attributes = []): MediaFile
{
    $bytes = FileSamples::png();
    $file = MediaFile::factory()->{$state}()->create([
        'organization_id' => $organization->id,
        'uploaded_by' => $uploader?->id,
        'purpose' => FilePurpose::LessonImage,
        'path' => 'organizations/test/lesson-images/'.strtolower((string) str()->ulid()).'.png',
        'original_name' => 'drill-press.png',
        'size' => strlen($bytes),
        'checksum' => hash('sha256', $bytes),
        ...$attributes,
    ]);

    if (in_array($state, ['clean', 'pending', 'attached'], true)) {
        Storage::disk('files')->put($file->path, $bytes);
    }

    return $file;
}

/**
 * @param  array<string, mixed>  ...$blocks
 * @return array<string, mixed>
 */
function body(array ...$blocks): array
{
    return ['type' => 'doc', 'content' => array_values($blocks)];
}

/**
 * @return array<string, mixed>
 */
function paragraph(string $text): array
{
    return ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]];
}

/**
 * @param  array<string, mixed>  $attrs
 * @return array<string, mixed>
 */
function imagePart(MediaFile|string $file, array $attrs = []): array
{
    return ['type' => 'image', 'attrs' => [
        'file' => $file instanceof MediaFile ? $file->public_id : $file,
        'alt' => 'A drill press',
        'decorative' => false,
        ...$attrs,
    ]];
}

/**
 * The file identifiers a lesson is linked to, as stored.
 *
 * @return list<string>
 */
function linkedImages(Lesson $lesson): array
{
    return withinOrganization($lesson->organization, fn () => LessonImage::query()
        ->where('lesson_id', $lesson->id)
        ->with('file')
        ->get()
        ->map(fn (LessonImage $link): string => $link->file->public_id)
        ->sort()
        ->values()
        ->all());
}

function freshFile(MediaFile $file): ?MediaFile
{
    return withinOrganization($file->organization, fn () => MediaFile::query()->whereKey($file->id)->first());
}
