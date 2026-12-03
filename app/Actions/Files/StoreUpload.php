<?php

declare(strict_types=1);

namespace App\Actions\Files;

use App\Domain\Files\FilePurpose;
use App\Domain\Files\UploadRefused;
use App\Domain\Files\UploadRules;
use App\Enums\ScanState;
use App\Jobs\Files\CheckStoredFile;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\OrganizationKeys;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class StoreUpload
{
    public function __construct(
        private readonly UploadRules $rules,
        private readonly OrganizationKeys $keys,
    ) {}

    /**
     * Check an upload, store its bytes privately under the organization's
     * prefix with a generated name, and record it as pending (RES-06 to
     * RES-09, TEN-08). The background check is queued once the record has
     * committed; until it passes, nobody can download the file.
     *
     * @throws UploadRefused
     */
    public function handle(User $uploader, Organization $organization, FilePurpose $purpose, UploadedFile $upload): MediaFile
    {
        $source = $upload->getRealPath();

        if ($source === false || ! $upload->isValid()) {
            throw UploadRefused::empty();
        }

        $detected = $this->rules->check($purpose, $source, $upload->getClientOriginalName());
        $disk = (string) config('lms.files.disk');
        $path = $this->keys->storagePath($purpose->folder(), $detected->extension);

        return DB::transaction(function () use ($uploader, $organization, $purpose, $upload, $source, $detected, $disk, $path): MediaFile {
            $file = MediaFile::query()->create([
                'organization_id' => $organization->id,
                'uploaded_by' => $uploader->id,
                'purpose' => $purpose,
                'disk' => $disk,
                'path' => $path,
                'original_name' => UploadRules::cleanName($upload->getClientOriginalName()),
                'extension' => $detected->extension,
                'mime_type' => $detected->mimeType,
                'size' => $detected->size,
                'checksum' => (string) hash_file('sha256', $source),
                'scan_state' => ScanState::Pending,
            ]);

            // Bytes are written only once the record exists for good, so a
            // rolled-back record never leaves bytes behind; the check is
            // queued after that.
            DB::afterCommit(fn () => $this->storeBytes($file, $source));
            CheckStoredFile::dispatch($file)->afterCommit();

            return $file;
        });
    }

    private function storeBytes(MediaFile $file, string $source): void
    {
        $stream = fopen($source, 'rb');

        try {
            if ($stream === false || ! Storage::disk($file->disk)->writeStream($file->path, $stream)) {
                throw new RuntimeException('The upload could not be stored.');
            }
        } catch (Throwable $exception) {
            Storage::disk($file->disk)->delete($file->path);
            $file->delete();

            throw $exception;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }
}
