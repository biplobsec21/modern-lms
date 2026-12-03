<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Tenancy\FileRetention;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('lms:files:prune')]
#[Description('Delete unused uploads, reject files whose check never finished, and remove old refused records')]
class PruneFiles extends Command
{
    public function handle(FileRetention $retention): int
    {
        $result = $retention->run();

        $this->components->info(sprintf(
            'Deleted %d unused files, rejected %d files whose check never finished, removed %d refused records.',
            $result->unusedDeleted,
            $result->unfinishedRejected,
            $result->refusedDeleted,
        ));

        return self::SUCCESS;
    }
}
