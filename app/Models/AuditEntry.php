<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\IsAuditEntry;
use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

/**
 * One entry of an organization's audit history (AUD-01). Written only
 * through App\Support\Audit\AuditLog.
 */
class AuditEntry extends Model
{
    use BelongsToOrganization, IsAuditEntry;

    protected $table = 'audit_logs';
}
