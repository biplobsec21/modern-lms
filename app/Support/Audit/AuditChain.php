<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Models\AuditEntry;
use App\Models\PlatformAuditEntry;

/**
 * The hash chain that makes each audit history tamper-evident (AUD-07).
 *
 * Every entry stores an HMAC-SHA256 over its canonical content and the hash
 * of the entry before it. Changing, removing or inserting an entry breaks the
 * link to the next one, and the key (AUDIT_CHAIN_KEY) keeps someone with only
 * database access from recomputing the chain. The key version is stored per
 * entry, so old entries still verify after the key is rotated.
 */
final class AuditChain
{
    public const string PLATFORM = 'platform';

    public const string GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    public static function forOrganization(int $organizationId): string
    {
        return "org:{$organizationId}";
    }

    public static function chainOf(AuditEntry|PlatformAuditEntry $entry): string
    {
        return $entry instanceof AuditEntry ? self::forOrganization($entry->organization_id) : self::PLATFORM;
    }

    /**
     * @throws AuditKeyMissing
     */
    public static function hash(AuditEntry|PlatformAuditEntry $entry): string
    {
        return hash_hmac('sha256', self::canonical($entry), self::key($entry->key_version));
    }

    public static function matches(AuditEntry|PlatformAuditEntry $entry): bool
    {
        return hash_equals(self::hash($entry), $entry->hash);
    }

    /**
     * The key for a version, from config('audit.keys').
     *
     * @throws AuditKeyMissing
     */
    public static function key(int $version): string
    {
        /** @var array<int, string> $keys */
        $keys = config('audit.keys', []);

        $key = $keys[$version] ?? null;

        if (! is_string($key) || $key === '') {
            throw AuditKeyMissing::forVersion($version);
        }

        return $key;
    }

    public static function currentKeyVersion(): int
    {
        $version = (int) config('audit.key_version', 1);

        self::key($version);

        return $version;
    }

    /**
     * Every stored field except the id and the hash itself, with explicit
     * types and sorted keys, so the string is the same when written and when
     * read back from MySQL or MariaDB.
     */
    public static function canonical(AuditEntry|PlatformAuditEntry $entry): string
    {
        $fields = [
            'chain' => self::chainOf($entry),
            'organization_id' => $entry instanceof AuditEntry ? (int) $entry->organization_id : null,
            'public_id' => (string) $entry->public_id,
            'sequence' => (int) $entry->sequence,
            'previous_hash' => (string) $entry->previous_hash,
            'action' => (string) $entry->action,
            'actor_type' => (string) $entry->actor_type,
            'actor_id' => self::intOrNull($entry->actor_id),
            'actor_public_id' => self::stringOrNull($entry->actor_public_id),
            'actor_name' => self::stringOrNull($entry->actor_name),
            'subject_type' => self::stringOrNull($entry->subject_type),
            'subject_public_id' => self::stringOrNull($entry->subject_public_id),
            'subject_label' => self::stringOrNull($entry->subject_label),
            'changes' => $entry->changes,
            'reason' => self::stringOrNull($entry->reason),
            'metadata' => $entry->metadata,
            'request_id' => self::stringOrNull($entry->request_id),
            'ip_address' => self::stringOrNull($entry->ip_address),
            'user_agent' => self::stringOrNull($entry->user_agent),
            'impersonator_id' => self::intOrNull($entry->impersonator_id),
            'support_grant_id' => self::intOrNull($entry->support_grant_id),
            'identifier' => $entry instanceof PlatformAuditEntry ? self::stringOrNull($entry->identifier) : null,
            'occurred_at' => $entry->occurred_at->format('Y-m-d H:i:s.u'),
            'key_version' => (int) $entry->key_version,
        ];

        return json_encode(self::sortKeys($fields), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private static function sortKeys(array $values): array
    {
        ksort($values, SORT_STRING);

        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $values[$key] = self::sortKeys($value);
            }
        }

        return $values;
    }

    private static function intOrNull(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
