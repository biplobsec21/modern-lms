<?php

declare(strict_types=1);

namespace App\Domain\Files;

use App\Actions\Organizations\ApplyOrganizationLogo;
use App\Support\Files\NoCleanFileAction;

/**
 * What an upload is for (RES-06). Each purpose declares its folder, the types
 * it accepts, how its images are re-encoded and what happens once a file is
 * clean. Size limits are configuration (lms.files.limits).
 *
 * A later feature adds a case here, a limit in config/lms.php, a download
 * rule in MediaFilePolicy and the handler that puts a clean file to use.
 */
enum FilePurpose: string
{
    case OrganizationLogo = 'organization_logo';
    case LessonImage = 'lesson_image';
    case Resource = 'resource';

    public function folder(): string
    {
        return match ($this) {
            self::OrganizationLogo => 'logos',
            self::LessonImage => 'lesson-images',
            self::Resource => 'resources',
        };
    }

    /**
     * Accepted file name extensions, each with the media types its content
     * may have. An extension has more than one where the detector's answer
     * depends on the content: a CSV file with one column is plain text.
     *
     * @return array<string, list<string>>
     */
    public function allowedTypes(): array
    {
        return match ($this) {
            self::OrganizationLogo, self::LessonImage => [
                'png' => ['image/png'],
                'jpg' => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'webp' => ['image/webp'],
            ],
            // The library's formats (RES-06). The older office formats are
            // left out: their macros cannot be told from their content.
            self::Resource => [
                'pdf' => ['application/pdf'],
                'docx' => [OfficeDocument::MEDIA_TYPES['docx']],
                'xlsx' => [OfficeDocument::MEDIA_TYPES['xlsx']],
                'pptx' => [OfficeDocument::MEDIA_TYPES['pptx']],
                'txt' => ['text/plain'],
                'csv' => ['text/csv', 'text/plain'],
                'png' => ['image/png'],
                'jpg' => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'webp' => ['image/webp'],
            ],
        };
    }

    /**
     * Every media type this purpose accepts, each once.
     *
     * @return list<string>
     */
    public function mediaTypes(): array
    {
        return array_values(array_unique(array_merge(...array_values($this->allowedTypes()))));
    }

    /**
     * The accepted types as people know them, for messages.
     */
    public function typesLabel(): string
    {
        return match ($this) {
            self::OrganizationLogo, self::LessonImage => 'PNG, JPEG, WebP',
            self::Resource => 'PDF, Word (.docx), Excel (.xlsx), PowerPoint (.pptx), text (.txt), CSV, PNG, JPEG, WebP',
        };
    }

    public function maxBytes(): int
    {
        return (int) config("lms.files.limits.{$this->value}");
    }

    /**
     * Images of this purpose are decoded and saved again by the check, which
     * drops their metadata (SEC-08). Files that are not images are left as
     * they are.
     */
    public function reencodesImages(): bool
    {
        return match ($this) {
            self::OrganizationLogo, self::LessonImage, self::Resource => true,
        };
    }

    /**
     * Largest width or height, in pixels, checked before an image is decoded.
     */
    public function maxDimension(): int
    {
        return match ($this) {
            self::OrganizationLogo, self::LessonImage => 4096,
            // A scanned page or a poster is larger than a picture in a lesson.
            self::Resource => 8192,
        };
    }

    /**
     * Whether a clean file of this purpose may be shown in the page, when its
     * type is also on the inline allow-list (RES-15).
     */
    public function allowsInline(): bool
    {
        return match ($this) {
            self::OrganizationLogo, self::LessonImage => true,
            // A resource is always a download, whatever its type.
            self::Resource => false,
        };
    }

    /**
     * Runs once a file of this purpose is clean, in the file's organization.
     *
     * @return class-string<HandlesCleanFile>
     */
    public function cleanHandler(): string
    {
        return match ($this) {
            self::OrganizationLogo => ApplyOrganizationLogo::class,
            // A lesson uses its image by reference, so nothing happens here.
            self::LessonImage => NoCleanFileAction::class,
            // A resource's version refers to its file from the start.
            self::Resource => NoCleanFileAction::class,
        };
    }
}
