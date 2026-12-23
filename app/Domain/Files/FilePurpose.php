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

    public function folder(): string
    {
        return match ($this) {
            self::OrganizationLogo => 'logos',
            self::LessonImage => 'lesson-images',
        };
    }

    /**
     * Accepted file name extensions, each with the media type its content
     * must have.
     *
     * @return array<string, string>
     */
    public function allowedTypes(): array
    {
        return match ($this) {
            self::OrganizationLogo, self::LessonImage => [
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
            ],
        };
    }

    /**
     * The accepted types as people know them, for messages.
     */
    public function typesLabel(): string
    {
        return match ($this) {
            self::OrganizationLogo, self::LessonImage => 'PNG, JPEG, WebP',
        };
    }

    public function maxBytes(): int
    {
        return (int) config("lms.files.limits.{$this->value}");
    }

    /**
     * Images of this purpose are decoded and saved again by the check, which
     * drops their metadata (SEC-08).
     */
    public function reencodesImages(): bool
    {
        return match ($this) {
            self::OrganizationLogo, self::LessonImage => true,
        };
    }

    /**
     * Largest width or height, in pixels, checked before an image is decoded.
     */
    public function maxDimension(): int
    {
        return match ($this) {
            self::OrganizationLogo, self::LessonImage => 4096,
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
        };
    }
}
