<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Enums\AuditAction;
use App\Models\AuditEntry;

/**
 * Writes audit entries as CSV (AUD-04).
 *
 * A cell that a spreadsheet would read as a formula (starting with =, +, -,
 *
 * @, tab or carriage return) is prefixed with an apostrophe, so an entry
 * that quotes user input cannot run anything when the file is opened.
 */
final class AuditCsv
{
    public const array HEADER = [
        'Time', 'Action', 'Action name', 'Actor', 'Actor ID', 'Subject type', 'Subject ID', 'Subject',
        'Changes', 'Reason', 'Details', 'Request ID', 'IP address', 'User agent', 'Entry ID',
    ];

    /**
     * @param  resource  $handle
     * @param  iterable<AuditEntry>  $entries
     */
    public static function write($handle, iterable $entries, string $timezone): void
    {
        // A byte-order mark, so spreadsheet programs read UTF-8 (Bangla names).
        fwrite($handle, "\u{FEFF}");
        fputcsv($handle, array_map(fn (string $title) => __($title), self::HEADER), escape: '');

        foreach ($entries as $entry) {
            fputcsv($handle, self::row($entry, $timezone), escape: '');
        }
    }

    /**
     * @return list<string>
     */
    public static function row(AuditEntry $entry, string $timezone): array
    {
        $action = AuditAction::tryFrom($entry->action);

        return array_map(self::guard(...), [
            $entry->occurred_at->copy()->setTimezone($timezone)->toIso8601String(),
            $entry->action,
            (string) __($action?->label() ?? $entry->action),
            (string) ($entry->actor_name ?? __($entry->actor_type === 'guest' ? 'Guest' : 'System')),
            (string) $entry->actor_public_id,
            (string) $entry->subject_type,
            (string) $entry->subject_public_id,
            (string) $entry->subject_label,
            $entry->changes === null ? '' : self::json($entry->changes),
            (string) $entry->reason,
            $entry->metadata === null ? '' : self::json($entry->metadata),
            (string) $entry->request_id,
            (string) $entry->ip_address,
            (string) $entry->user_agent,
            $entry->public_id,
        ]);
    }

    public static function guard(string $value): string
    {
        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    /**
     * @param  array<array-key, mixed>  $value
     */
    private static function json(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
