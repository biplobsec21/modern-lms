<?php

declare(strict_types=1);

namespace App\Support\Audit;

/**
 * Builds the "changes" of an audit entry for a record that carries lists
 * and long text beside its short values (AUD-02):
 *
 *  - short values as from/to, like AuditChanges::between();
 *  - lists as the names added and removed;
 *  - long text only as the word "changed", never the text.
 */
final class ListChanges
{
    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @param  list<string>  $lists  keys whose values are lists of short names
     * @param  list<string>  $long  keys recorded only as "changed"
     * @return array<string, mixed>
     */
    public static function between(array $before, array $after, array $lists = [], array $long = []): array
    {
        $special = [...$lists, ...$long];

        $changes = AuditChanges::between(
            array_diff_key($before, array_flip($special)),
            array_diff_key($after, array_flip($special)),
        );

        foreach ($lists as $key) {
            $from = array_values((array) ($before[$key] ?? []));
            $to = array_values((array) ($after[$key] ?? []));
            $difference = array_filter([
                'added' => array_values(array_diff($to, $from)),
                'removed' => array_values(array_diff($from, $to)),
            ]);

            if ($difference !== []) {
                $changes[$key] = $difference;
            }
        }

        foreach ($long as $key) {
            // Nothing before and nothing after is no change: an empty
            // description on a new record is not "changed".
            if (self::filled($before[$key] ?? null) !== self::filled($after[$key] ?? null)) {
                $changes[$key] = AuditChanges::REDACTED;
            }
        }

        return AuditChanges::clean($changes);
    }

    /**
     * The value with every kind of "empty" folded into null.
     */
    private static function filled(mixed $value): mixed
    {
        return $value === '' || $value === [] ? null : $value;
    }
}
