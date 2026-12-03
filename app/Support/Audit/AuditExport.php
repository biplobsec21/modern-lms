<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Models\AuditEntry;
use Illuminate\Database\Eloquent\Builder;

/**
 * An export that was allowed and recorded, ready to be written (AUD-04).
 */
final readonly class AuditExport
{
    /**
     * @param  Builder<AuditEntry>  $entries
     */
    public function __construct(
        public int $count,
        public string $filename,
        private Builder $entries,
        private string $timezone,
    ) {}

    /**
     * Must run inside the organization: the entries are organization-owned.
     *
     * @param  resource  $handle
     */
    public function write($handle): void
    {
        AuditCsv::write($handle, $this->entries->lazyByIdDesc(500, 'sequence'), $this->timezone);
    }
}
