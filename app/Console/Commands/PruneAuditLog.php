<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Audit\AuditRetention;
use App\Support\Audit\RetentionTooShort;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('lms:audit:prune')]
#[Description('Remove audit entries older than their retention period (AUD-05)')]
class PruneAuditLog extends Command
{
    public function handle(AuditRetention $retention): int
    {
        try {
            $result = $retention->run();
        } catch (RetentionTooShort $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf(
            'Removed %d organization entries before %s and %d platform entries before %s.',
            $result->organizationRemoved,
            $result->organizationCutoff->toDateString(),
            $result->platformRemoved,
            $result->platformCutoff->toDateString(),
        ));

        return self::SUCCESS;
    }
}
