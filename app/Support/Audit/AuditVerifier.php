<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Models\AuditEntry;
use App\Models\Organization;
use App\Models\PlatformAuditEntry;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Support\Facades\DB;

/**
 * Checks that no audit history was altered (AUD-07).
 *
 * Walks each chain from its oldest remaining entry to its head and reports
 * the first entry that does not link up. Entries removed by the retention
 * run are only ever the oldest, so a chain may start after sequence 1.
 */
final class AuditVerifier
{
    public function __construct(private readonly CurrentOrganization $current) {}

    /**
     * @return list<ChainReport>
     */
    public function verifyAll(): array
    {
        $reports = [];

        foreach (DB::table('audit_chain_heads')->orderBy('chain')->pluck('chain') as $chain) {
            $reports[] = $this->verify((string) $chain);
        }

        return $reports;
    }

    public function verify(string $chain): ChainReport
    {
        $head = DB::table('audit_chain_heads')->where('chain', $chain)->first();
        $headSequence = $head === null ? 0 : (int) $head->sequence;
        $headHash = $head === null ? AuditChain::GENESIS : (string) $head->hash;

        if ($chain === AuditChain::PLATFORM) {
            return self::check($chain, PlatformAuditEntry::query()->lazyById(500, 'sequence'), $headSequence, $headHash);
        }

        $organization = Organization::withTrashed()->findOrFail((int) substr($chain, strlen('org:')));

        return $this->current->runAs($organization, fn () => self::check(
            $chain,
            AuditEntry::query()->lazyById(500, 'sequence'),
            $headSequence,
            $headHash,
        ));
    }

    /**
     * @param  iterable<AuditEntry|PlatformAuditEntry>  $entries  in sequence order
     */
    public static function check(string $chain, iterable $entries, int $headSequence, string $headHash): ChainReport
    {
        $count = 0;
        $previous = null;

        $broken = fn (int $at, string $problem) => ChainReport::broken($chain, $count, $headSequence, $headHash, $at, $problem);

        foreach ($entries as $entry) {
            $count++;

            if ($previous === null) {
                if ($entry->sequence === 1 && ! hash_equals(AuditChain::GENESIS, $entry->previous_hash)) {
                    return $broken(1, 'The first entry does not start the chain.');
                }
            } else {
                if ($entry->sequence !== $previous->sequence + 1) {
                    return $broken($previous->sequence + 1, "Entry missing: the sequence jumps from {$previous->sequence} to {$entry->sequence}.");
                }

                if (! hash_equals($previous->hash, $entry->previous_hash)) {
                    return $broken($entry->sequence, 'The link to the previous entry does not match.');
                }
            }

            if (! AuditChain::matches($entry)) {
                return $broken($entry->sequence, 'The content of the entry does not match its hash.');
            }

            $previous = $entry;
        }

        if ($previous !== null && ($previous->sequence !== $headSequence || ! hash_equals($headHash, $previous->hash))) {
            return $broken(
                $previous->sequence + 1,
                "The history ends at entry {$previous->sequence}, but the last recorded link is entry {$headSequence}.",
            );
        }

        return ChainReport::intact($chain, $count, $headSequence, $headHash);
    }
}
