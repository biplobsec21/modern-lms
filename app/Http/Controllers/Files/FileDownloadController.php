<?php

namespace App\Http\Controllers\Files;

use App\Http\Controllers\Controller;
use App\Http\Responses\FileResponse;
use App\Models\MediaFile;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The one way to a stored file's bytes (RES-07, SEC-08): a signed, expiring
 * link inside the file's organization. Non-members get "not found" from
 * ResolveOrganization, another organization's file does not bind, and an
 * expired or altered link is refused by the signature check.
 */
class FileDownloadController extends Controller
{
    public function show(Request $request, Organization $organization, MediaFile $file): StreamedResponse
    {
        Gate::authorize('download', [$file, $organization]);

        return FileResponse::make($file, $request->integer('expires'));
    }
}
