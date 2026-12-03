<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Models\AuditEntry;
use App\Models\PlatformAuditEntry;
use Illuminate\Support\Facades\Log;

/**
 * Structured security events in a log outside the application database
 * (SEC-12), so they survive even if the database is lost or altered.
 *
 * Lines are JSON (config/logging.php, channel "security"). They carry what
 * the audit entry carries, already redacted, and never a secret.
 */
final class SecurityLog
{
    public const string CHANNEL = 'security';

    public static function entry(AuditEntry|PlatformAuditEntry $entry): void
    {
        Log::channel(self::CHANNEL)->info($entry->action, array_filter([
            'event' => $entry->action,
            'entry' => $entry->public_id,
            'chain' => AuditChain::chainOf($entry),
            'sequence' => $entry->sequence,
            'occurred_at' => $entry->occurred_at->format('Y-m-d\TH:i:s.u\Z'),
            'actor_type' => $entry->actor_type,
            'actor' => $entry->actor_public_id,
            'subject_type' => $entry->subject_type,
            'subject' => $entry->subject_public_id,
            'identifier' => $entry instanceof PlatformAuditEntry ? $entry->identifier : null,
            'changes' => $entry->changes,
            'metadata' => $entry->metadata,
            'request_id' => $entry->request_id,
            'ip_address' => $entry->ip_address,
            'user_agent' => $entry->user_agent,
        ], fn ($value) => $value !== null));
    }

    /**
     * Writes the result of a chain check, with the head hash, so a later
     * check can compare against a copy kept outside the database.
     */
    public static function chainChecked(ChainReport $report): void
    {
        $context = [
            'event' => 'audit.chain_checked',
            'chain' => $report->chain,
            'intact' => $report->intact,
            'entries' => $report->entries,
            'head_sequence' => $report->headSequence,
            'head_hash' => $report->headHash,
            'broken_at' => $report->brokenAt,
            'problem' => $report->problem,
        ];

        $report->intact
            ? Log::channel(self::CHANNEL)->info('audit.chain_checked', $context)
            : Log::channel(self::CHANNEL)->critical('audit.chain_checked', $context);
    }
}
