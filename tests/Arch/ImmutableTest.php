<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Records that are written once (CRS-09, CRS-15)
|--------------------------------------------------------------------------
|
| A published version of a course never changes. Its four models guard
| themselves with App\Concerns\Immutable, are written in one place, and no
| application code changes or deletes them, by model or by query.
|
*/

use App\Concerns\Immutable;
use App\Models\CourseEvent;
use App\Models\CourseVersion;
use App\Models\CourseVersionImage;
use App\Models\CourseVersionLesson;
use App\Models\CourseVersionModule;

const IMMUTABLE_BASE_PATH = __DIR__.'/../..';

const VERSION_MODELS = [CourseVersion::class, CourseVersionModule::class, CourseVersionLesson::class, CourseVersionImage::class];

test('the version models and the course history guard themselves', function () {
    foreach ([...VERSION_MODELS, CourseEvent::class] as $model) {
        expect(in_array(Immutable::class, class_uses_recursive($model), true))->toBeTrue("{$model} must use Immutable.");
    }
});

test('version rows are created only by CourseVersions', function () {
    $creators = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(IMMUTABLE_BASE_PATH.'/app', FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        $source = (string) file_get_contents($file->getPathname());

        foreach (VERSION_MODELS as $model) {
            if (preg_match('/\b'.class_basename($model).'::query\(\)\s*->create\(/', $source) === 1) {
                $creators[] = basename($file->getPathname());
            }
        }
    }

    expect(array_values(array_unique($creators)))->toBe(['CourseVersions.php']);
});

test('no application code changes or deletes a version', function () {
    $offenders = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(IMMUTABLE_BASE_PATH.'/app', FilesystemIterator::SKIP_DOTS));
    $names = implode('|', array_map(class_basename(...), VERSION_MODELS));

    foreach ($files as $file) {
        $source = (string) file_get_contents($file->getPathname());

        // A query on a version model that ends in a write: Model::query()...->update( / ->delete(
        if (preg_match('/\b('.$names.')::query\(\)(?:(?!;).)*->(update|delete|forceDelete|upsert|increment|decrement)\(/s', $source) === 1) {
            $offenders[] = str_replace(realpath(IMMUTABLE_BASE_PATH).'/', '', (string) realpath($file->getPathname()));
        }
    }

    expect($offenders)->toBe([]);
});
