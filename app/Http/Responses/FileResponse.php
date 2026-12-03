<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Domain\Files\UploadPolicy;
use App\Models\MediaFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a clean stored file (RES-07, RES-15, SEC-08): as an attachment with
 * its original name unless its purpose and type may be shown in the page,
 * never sniffed, and sandboxed so the browser runs nothing in it.
 */
final class FileResponse
{
    public static function make(MediaFile $file, int $expiresAt): StreamedResponse
    {
        $inline = $file->purpose->allowsInline() && UploadPolicy::displaysInline($file->mime_type);
        $maxAge = max(0, $expiresAt - now()->getTimestamp());

        return Storage::disk($file->disk)->response(
            $file->path,
            $file->original_name,
            [
                'Content-Type' => $file->mime_type,
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => "default-src 'none'; sandbox",
                'Cache-Control' => "private, max-age={$maxAge}",
                'Cross-Origin-Resource-Policy' => 'same-origin',
            ],
            $inline ? 'inline' : 'attachment',
        );
    }
}
