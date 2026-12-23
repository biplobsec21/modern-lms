<?php

declare(strict_types=1);

namespace App\Actions\Files;

use App\Domain\Files\HandlesCleanFile;
use App\Domain\Files\UploadRefused;
use App\Domain\Files\UploadRules;
use App\Enums\AuditAction;
use App\Enums\ScanState;
use App\Models\MediaFile;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Files\Scanning\FileScanner;
use App\Support\Files\Scanning\ScannerUnavailable;
use GdImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CheckFile
{
    public const string MISSING = 'File is missing';

    public const string CHANGED = 'File changed after upload';

    public const string UNREADABLE_IMAGE = 'Image could not be read';

    public const string UNFINISHED = 'Check did not finish';

    public function __construct(
        private readonly UploadRules $rules,
        private readonly FileScanner $scanner,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Check a pending file in the background (SEC-08), in this order:
     *
     *  1. the stored bytes still match the record (size, checksum, type);
     *  2. the bytes as uploaded are scanned for malware;
     *  3. images are checked for size, then decoded and saved again, which
     *     drops their metadata.
     *
     * The file then becomes clean (and its purpose puts it to use), infected
     * or rejected. Refused files lose their bytes and are audited.
     *
     * @throws ScannerUnavailable the file stays pending; the job retries
     */
    public function handle(MediaFile $file): void
    {
        if ($file->scan_state !== ScanState::Pending) {
            return;
        }

        $local = $this->copyToLocal($file);

        if ($local === null) {
            $this->refuse($file, ScanState::Rejected, self::MISSING);

            return;
        }

        try {
            $problem = $this->verify($file, $local);

            if ($problem !== null) {
                $this->refuse($file, ScanState::Rejected, $problem);

                return;
            }

            $result = $this->scanner->scan($local);

            if ($result->infected) {
                $this->refuse($file, ScanState::Infected, (string) $result->signature);

                return;
            }

            if ($this->reencodes($file)) {
                $problem = $this->reencode($file, $local);

                if ($problem !== null) {
                    $this->refuse($file, ScanState::Rejected, $problem);

                    return;
                }
            }

            $this->release($file, $local);
        } finally {
            @unlink($local);
        }
    }

    /**
     * Give up on a file whose check never finished (the daily cleanup, after
     * 7 days): it loses its bytes and is rejected, like any refused file.
     */
    public function rejectUnfinished(MediaFile $file): void
    {
        if ($file->scan_state === ScanState::Pending) {
            $this->refuse($file, ScanState::Rejected, self::UNFINISHED);
        }
    }

    private function verify(MediaFile $file, string $local): ?string
    {
        if (filesize($local) !== $file->size || hash_file('sha256', $local) !== $file->checksum) {
            return self::CHANGED;
        }

        try {
            $detected = $this->rules->check($file->purpose, $local, 'file.'.$file->extension);
        } catch (UploadRefused $refused) {
            return 'Type check failed: '.$refused->reason;
        }

        return $detected->mimeType === $file->mime_type ? null : self::CHANGED;
    }

    /**
     * Check the dimensions before decoding, then decode and encode again in
     * the same format. Returns the reason when the image is refused.
     */
    private function reencode(MediaFile $file, string $local): ?string
    {
        $size = @getimagesize($local);

        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            return self::UNREADABLE_IMAGE;
        }

        $limit = $file->purpose->maxDimension();

        if ($size[0] > $limit || $size[1] > $limit) {
            return "Image is larger than {$limit} pixels";
        }

        $image = @imagecreatefromstring((string) file_get_contents($local));

        if (! $image instanceof GdImage) {
            return self::UNREADABLE_IMAGE;
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        $written = match ($file->mime_type) {
            'image/png' => imagepng($image, $local, 9),
            'image/jpeg' => imagejpeg($image, $local, 90),
            'image/webp' => imagewebp($image, $local, 90),
            default => false,
        };

        clearstatcache(true, $local);

        return $written ? null : self::UNREADABLE_IMAGE;
    }

    private function release(MediaFile $file, string $local): void
    {
        $released = DB::transaction(function () use ($file, $local): bool {
            $locked = MediaFile::query()->lockForUpdate()->find($file->id);

            if ($locked === null || $locked->scan_state !== ScanState::Pending) {
                return false;
            }

            if ($this->reencodes($locked)) {
                $stream = fopen($local, 'rb');

                if ($stream === false) {
                    throw new RuntimeException('The checked file could not be read back.');
                }

                try {
                    Storage::disk($locked->disk)->writeStream($locked->path, $stream);
                } finally {
                    fclose($stream);
                }
            }

            $locked->forceFill([
                'scan_state' => ScanState::Clean,
                'scan_detail' => null,
                'size' => (int) filesize($local),
                'checksum' => (string) hash_file('sha256', $local),
                'checked_at' => now(),
            ])->save();

            $file->setRawAttributes($locked->getAttributes(), true);

            return true;
        });

        if ($released) {
            $this->handler($file)->handleCleanFile($file);
        }
    }

    /**
     * Only an image is decoded and saved again; a document of a purpose that
     * also takes images is released as it was uploaded.
     */
    private function reencodes(MediaFile $file): bool
    {
        return $file->purpose->reencodesImages() && str_starts_with($file->mime_type, 'image/');
    }

    private function handler(MediaFile $file): HandlesCleanFile
    {
        $handler = app($file->purpose->cleanHandler());

        if (! $handler instanceof HandlesCleanFile) {
            throw new RuntimeException("The clean-file handler of [{$file->purpose->value}] does not implement HandlesCleanFile.");
        }

        return $handler;
    }

    private function refuse(MediaFile $file, ScanState $state, string $detail): void
    {
        $refused = DB::transaction(function () use ($file, $state, $detail): bool {
            $locked = MediaFile::query()->with(['uploader', 'organization'])->lockForUpdate()->find($file->id);

            if ($locked === null || $locked->scan_state !== ScanState::Pending) {
                return false;
            }

            $locked->forceFill([
                'scan_state' => $state,
                'scan_detail' => mb_substr($detail, 0, 255),
                'checked_at' => now(),
            ])->save();

            $this->audit->record(
                $locked->organization,
                $state === ScanState::Infected ? AuditAction::FileInfected : AuditAction::FileRejected,
                AuditSubject::for($locked),
                reason: $detail,
                metadata: array_filter([
                    'purpose' => $locked->purpose->value,
                    'uploader' => $locked->uploader?->public_id,
                    'media_type' => $locked->mime_type,
                    'size' => $locked->size,
                    'checksum' => $locked->checksum,
                ], fn ($value) => $value !== null),
            );

            $file->setRawAttributes($locked->getAttributes(), true);

            return true;
        });

        if ($refused) {
            $file->deleteBytes();
        }
    }

    /**
     * The stored bytes in a temporary local file, or null when they are gone.
     */
    private function copyToLocal(MediaFile $file): ?string
    {
        $disk = Storage::disk($file->disk);

        if (! $disk->exists($file->path)) {
            return null;
        }

        $local = (string) tempnam(sys_get_temp_dir(), 'lms-check');
        $source = $disk->readStream($file->path);
        $target = fopen($local, 'wb');

        if (! is_resource($source) || $target === false) {
            @unlink($local);

            return null;
        }

        stream_copy_to_stream($source, $target);
        fclose($source);
        fclose($target);

        return $local;
    }
}
