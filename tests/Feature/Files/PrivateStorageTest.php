<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;

/*
 * Stored files are never reachable at a public address (RES-07, TEN-08): the
 * private disks have Laravel's built-in serving turned off.
 */

it('keeps the private disks unserved', function (string $disk) {
    expect(config("filesystems.disks.{$disk}.serve"))->toBeFalse();
})->with(['local', 'files']);

it('answers not found for a stored file\'s path under /storage', function () {
    Storage::disk('files')->put('organizations/x/logos/a.png', 'bytes');

    try {
        $this->get('/storage/organizations/x/logos/a.png')->assertNotFound();
        $this->get('/storage/files/organizations/x/logos/a.png')->assertNotFound();
    } finally {
        Storage::disk('files')->deleteDirectory('organizations/x');
    }
});

it('stores files on the disk named by the files setting', function () {
    expect(config('lms.files.disk'))->toBe('files')
        ->and(config('filesystems.disks.files-s3.options.ServerSideEncryption'))->toBe('AES256');
});
