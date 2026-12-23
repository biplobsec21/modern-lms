<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ScanState;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;
use App\Support\Courses\LessonImages;
use App\Support\Files\FileUrls;

/**
 * Where the images of a lesson body stand for one viewer (CRS-06, RES-07,
 * SEC-08): "ready" with a short-lived link, "pending" while the file is
 * being checked, "refused" when it failed, and "unavailable" for a file the
 * viewer may not see or that does not exist. The last two cases look the
 * same from outside, so the answer tells nobody whether a file exists.
 */
final class LessonImageStatus
{
    public const string READY = 'ready';

    public const string PENDING = 'pending';

    public const string REFUSED = 'refused';

    public const string UNAVAILABLE = 'unavailable';

    /**
     * @param  list<string>  $ids  file identifiers, as image parts hold them
     * @return array<string, array{state: string, url: string|null}> keyed by identifier
     */
    public static function map(User $viewer, Organization $organization, array $ids): array
    {
        $ids = array_values(array_unique(array_map(strtoupper(...), $ids)));
        $visible = LessonImages::visible($viewer, $organization, LessonImages::files($organization, $ids))
            ->keyBy(fn (MediaFile $file): string => strtoupper($file->public_id));

        $map = [];

        foreach ($ids as $id) {
            $file = $visible->get($id);
            $map[$id] = $file === null ? ['state' => self::UNAVAILABLE, 'url' => null] : self::of($organization, $file);
        }

        return $map;
    }

    /**
     * @return array{state: string, url: string|null}
     */
    public static function of(Organization $organization, MediaFile $file): array
    {
        return match (true) {
            $file->scan_state === ScanState::Pending => ['state' => self::PENDING, 'url' => null],
            $file->scan_state !== ScanState::Clean => ['state' => self::REFUSED, 'url' => null],
            $file->isDownloadable() => ['state' => self::READY, 'url' => app(FileUrls::class)->download($organization, $file)],
            default => ['state' => self::UNAVAILABLE, 'url' => null],
        };
    }
}
