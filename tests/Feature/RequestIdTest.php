<?php

declare(strict_types=1);

use App\Support\RequestId;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;

it('adds a generated request ID to the response and the log context', function () {
    $response = $this->get(route('home'));

    $id = $response->headers->get(RequestId::HEADER);

    expect(Str::isUuid($id))->toBeTrue()
        ->and(Context::get(RequestId::CONTEXT_KEY))->toBe($id)
        ->and(RequestId::current())->toBe($id);
});

it('keeps a well-formed request ID supplied by the caller', function () {
    $this->get(route('home'), [RequestId::HEADER => 'trace-1234.abcd_EF'])
        ->assertHeader(RequestId::HEADER, 'trace-1234.abcd_EF');
});

it('replaces a malformed request ID supplied by the caller', function (string $supplied) {
    $id = $this->get(route('home'), [RequestId::HEADER => $supplied])
        ->headers->get(RequestId::HEADER);

    expect($id)->not->toBe($supplied)
        ->and(Str::isUuid($id))->toBeTrue();
})->with([
    'too short' => 'abc',
    'unsafe characters' => "bad id\twith <spaces>",
    'too long' => str_repeat('a', 65),
]);

it('adds the request ID to error responses too', function () {
    $response = $this->get('/this-route-does-not-exist/at/all');

    expect($response->headers->get(RequestId::HEADER))->not->toBeNull();
});
