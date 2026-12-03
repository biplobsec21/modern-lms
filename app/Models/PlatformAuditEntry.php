<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\IsAuditEntry;
use Illuminate\Database\Eloquent\Model;

/**
 * One entry of the platform audit history: account, sign-in and security
 * events of a person, who may belong to several organizations, and
 * platform-level runs such as retention. Written only through
 * App\Support\Audit\AuditLog.
 *
 * @property string|null $identifier
 */
class PlatformAuditEntry extends Model
{
    use IsAuditEntry;

    protected $table = 'platform_audit_logs';
}
