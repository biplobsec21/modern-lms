<?php

declare(strict_types=1);

namespace App\Support\Audit;

use BackedEnum;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Builds the "changes" and "metadata" of an audit entry and keeps secrets out
 * of them (AUD-02).
 *
 * - A sensitive key (password, code, token, secret...) is stored as "changed",
 *   whatever its value, at any depth.
 * - Enums become their value, dates ISO 8601 in UTC, floats strings, so the
 *   stored JSON reads back exactly as it was hashed.
 * - A value longer than 1,000 characters is refused: an audit entry records
 *   what changed, not documents.
 */
final class AuditChanges
{
    public const string REDACTED = 'changed';

    public const int MAX_VALUE_LENGTH = 1000;

    /**
     * Key fragments that mark a value as secret. Matched against the key in
     * lower case, so "two_factor_secret" and "remember_token" are covered.
     */
    private const array SENSITIVE = [
        'password',
        'remember_token',
        'two_factor',
        'recovery',
        'secret',
        'token',
        'otp',
        'passcode',
        'code',
    ];

    /**
     * Keys that contain a sensitive fragment but are safe to keep.
     */
    private const array SAFE = [
        'country_code',
        'branch_code',
        'course_code',
        'program_code',
    ];

    /**
     * The fields whose value differs, as [field => ['from' => ..., 'to' => ...]].
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{from: mixed, to: mixed}>
     */
    public static function between(array $before, array $after): array
    {
        $changes = [];

        foreach (array_keys($before + $after) as $field) {
            $from = $before[$field] ?? null;
            $to = $after[$field] ?? null;

            if (self::normalize($from) !== self::normalize($to)) {
                $changes[$field] = ['from' => $from, 'to' => $to];
            }
        }

        return self::clean($changes);
    }

    /**
     * Redact and normalize an array before it is stored.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     *
     * @throws InvalidArgumentException
     */
    public static function clean(array $values): array
    {
        $clean = [];

        foreach ($values as $key => $value) {
            if (is_string($key) && self::isSensitive($key)) {
                $clean[$key] = self::redactedShape($value);

                continue;
            }

            $clean[$key] = is_array($value) ? self::clean($value) : self::normalize($value, (string) $key);
        }

        return $clean;
    }

    public static function isSensitive(string $key): bool
    {
        $key = strtolower($key);

        if (in_array($key, self::SAFE, true)) {
            return false;
        }

        foreach (self::SENSITIVE as $fragment) {
            if (str_contains($key, $fragment)) {
                return true;
            }
        }

        return false;
    }

    /**
     * A changed secret keeps its from/to shape, so the history still shows
     * that it changed, but neither value.
     */
    private static function redactedShape(mixed $value): mixed
    {
        if (is_array($value) && array_key_exists('from', $value) && array_key_exists('to', $value)) {
            return ['from' => self::REDACTED, 'to' => self::REDACTED];
        }

        return self::REDACTED;
    }

    private static function normalize(mixed $value, string $key = ''): mixed
    {
        $value = match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof DateTimeInterface => CarbonImmutable::instance($value)->utc()->format('Y-m-d\TH:i:s\Z'),
            is_float($value) => (string) $value,
            default => $value,
        };

        if (is_object($value) || is_resource($value)) {
            throw new InvalidArgumentException("Audit value [{$key}] must be a scalar, enum, date or array.");
        }

        if (is_string($value) && mb_strlen($value) > self::MAX_VALUE_LENGTH) {
            throw new InvalidArgumentException("Audit value [{$key}] is longer than ".self::MAX_VALUE_LENGTH.' characters.');
        }

        return $value;
    }
}
