<?php

declare(strict_types=1);

/*
 * Files stay within their organization (TEN-05, RES-07): a file is
 * addressed inside its organization's address, so another organization's
 * file is "not found", with or without a valid signature.
 */

use App\Support\Files\FileUrls;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

require_once __DIR__.'/Support.php';

pest()->group('isolation');

it('answers not found for another organization\'s file under one\'s own address, with or without a signature', function () {
    ['a' => $a, 'b' => $b] = twoOrganizations();

    // A correctly signed link, but for B's address and A's file.
    $signed = URL::temporarySignedRoute('organization.files.show', Carbon::createFromTimestamp(FileUrls::expiresAt()), [
        'organization' => $b['organization']->slug,
        'file' => $a['file']->public_id,
    ]);
    $unsigned = route('organization.files.show', ['organization' => $b['organization']->slug, 'file' => $a['file']->public_id]);

    $this->actingAs($b['owner'])->get($signed)->assertNotFound();
    $this->actingAs($b['owner'])->get($unsigned)->assertNotFound();
});

it('answers not found to a member of another organization holding a valid link', function () {
    ['a' => $a, 'b' => $b] = twoOrganizations();

    $link = app(FileUrls::class)->download($a['organization'], $a['file']);

    $this->actingAs($b['owner'])->get($link)->assertNotFound();
});
