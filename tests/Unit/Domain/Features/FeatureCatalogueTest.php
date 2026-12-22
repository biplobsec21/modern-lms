<?php

declare(strict_types=1);

/*
 * The catalogue of optional modules (ORG-11, spec section 5.1; openspec:
 * feature-flags, "Module catalogue").
 */

use App\Enums\Feature;

/**
 * @return array<string, string>
 */
function languageLines(string $locale): array
{
    return json_decode((string) file_get_contents(__DIR__."/../../../../lang/{$locale}.json"), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * @return list<string>
 */
function featureKeys(bool $enabledByDefault): array
{
    $keys = array_map(
        fn (Feature $feature) => $feature->value,
        array_filter(Feature::cases(), fn (Feature $feature) => $feature->enabledByDefault() === $enabledByDefault),
    );

    sort($keys);

    return $keys;
}

it('holds exactly the flags that are on by default', function () {
    expect(featureKeys(true))->toBe([
        'automation-rules',
        'lti-platform',
        'offline-access',
        'packaged-content',
        'peer-assessment',
        'retrieval-practice',
        'standards-import',
    ]);
});

it('holds exactly the flags that are off by default', function () {
    expect(featureKeys(false))->toBe([
        'ai-features',
        'commerce',
        'custom-domain',
        'direct-messaging',
        'discussion-forums',
        'enterprise-identity',
        'gamification',
        'guardian-access',
        'learner-support-records',
        'live-classroom',
        'messaging-channels',
        'plan-billing',
        'remote-proctoring',
        'self-registration',
        'sis-sync',
        'social-sign-in',
        'verifiable-credentials',
        'vocational-suite',
    ]);
});

it('has no flag for passkeys', function () {
    expect(Feature::tryFrom('passkeys'))->toBeNull();
});

it('keeps plan billing for the platform alone', function () {
    $platformOnly = array_values(array_filter(Feature::cases(), fn (Feature $feature) => $feature->isPlatformOnly()));

    expect($platformOnly)->toBe([Feature::PlanBilling]);
});

it('uses lowercase kebab-case keys', function (Feature $feature) {
    expect($feature->value)->toMatch('/^[a-z]+(-[a-z]+)*$/');
})->with(Feature::cases());

it('names the requirement groups each flag controls', function (Feature $feature) {
    expect($feature->requirements())->not->toBeEmpty();
})->with(Feature::cases());

it('has a label and a summary in every interface language', function (Feature $feature) {
    foreach (['en', 'bn'] as $locale) {
        $lines = languageLines($locale);

        expect($lines)->toHaveKey($feature->label())
            ->and($lines)->toHaveKey($feature->summary());
    }

    expect(languageLines('bn')[$feature->label()])->not->toBe($feature->label())
        ->and(languageLines('bn')[$feature->summary()])->not->toBe($feature->summary());
})->with(Feature::cases());
