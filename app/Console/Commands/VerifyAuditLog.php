<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Audit\AuditVerifier;
use App\Support\Audit\SecurityLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('lms:audit:verify {--chain= : Check one history only, e.g. "platform" or "org:12"}')]
#[Description('Check that no audit history was altered (AUD-07)')]
class VerifyAuditLog extends Command
{
    public function handle(AuditVerifier $verifier): int
    {
        $chain = $this->option('chain');
        $reports = is_string($chain) && $chain !== '' ? [$verifier->verify($chain)] : $verifier->verifyAll();

        $broken = 0;
        $rows = [];

        foreach ($reports as $report) {
            SecurityLog::chainChecked($report);

            $rows[] = [$report->chain, $report->entries, $report->headSequence, $report->intact ? 'intact' : "BROKEN at entry {$report->brokenAt}"];

            if (! $report->intact) {
                $broken++;
                $this->components->error("{$report->chain}: entry {$report->brokenAt}. {$report->problem}");
            }
        }

        $this->table(['History', 'Entries kept', 'Last entry', 'Result'], $rows);

        if ($broken > 0) {
            $this->components->error("{$broken} of ".count($reports).' histories are broken.');

            return self::FAILURE;
        }

        $this->components->info('All '.count($reports).' histories are intact.');

        return self::SUCCESS;
    }
}
