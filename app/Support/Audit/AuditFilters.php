<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Enums\AuditAction;
use App\Enums\AuditActionGroup;
use Carbon\CarbonImmutable;

/**
 * Filters of the organization audit history (AUD-04).
 *
 * Dates are the organization's calendar days, already turned into UTC
 * instants; the raw values are kept to echo them back to the page and to
 * record what an export contained.
 */
final readonly class AuditFilters
{
    public function __construct(
        public ?string $fromDate = null,
        public ?string $toDate = null,
        public ?CarbonImmutable $from = null,
        public ?CarbonImmutable $until = null,
        public ?string $actor = null,
        public ?AuditAction $action = null,
        public ?AuditActionGroup $group = null,
        public ?string $subject = null,
    ) {}

    /**
     * @param  array{from?: string|null, to?: string|null, actor?: string|null, action?: string|null, group?: string|null, subject?: string|null}  $input  validated input
     */
    public static function fromInput(array $input, string $timezone): self
    {
        $fromDate = self::blankToNull($input['from'] ?? null);
        $toDate = self::blankToNull($input['to'] ?? null);
        $action = self::blankToNull($input['action'] ?? null);
        $group = self::blankToNull($input['group'] ?? null);

        return new self(
            fromDate: $fromDate,
            toDate: $toDate,
            from: $fromDate === null ? null : CarbonImmutable::createFromFormat('!Y-m-d', $fromDate, $timezone)?->utc(),
            until: $toDate === null ? null : CarbonImmutable::createFromFormat('!Y-m-d', $toDate, $timezone)?->addDay()->utc(),
            actor: self::blankToNull($input['actor'] ?? null),
            action: $action === null ? null : AuditAction::from($action),
            group: $group === null ? null : AuditActionGroup::from($group),
            subject: self::blankToNull($input['subject'] ?? null),
        );
    }

    /**
     * The filters as the page sent them.
     *
     * @return array{from: string|null, to: string|null, actor: string|null, action: string|null, group: string|null, subject: string|null}
     */
    public function toArray(): array
    {
        return [
            'from' => $this->fromDate,
            'to' => $this->toDate,
            'actor' => $this->actor,
            'action' => $this->action?->value,
            'group' => $this->group?->value,
            'subject' => $this->subject,
        ];
    }

    private static function blankToNull(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
