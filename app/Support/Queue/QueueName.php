<?php

declare(strict_types=1);

namespace App\Support\Queue;

/**
 * The queues background work runs on, by priority (OPS-06, TEN-07, NFR-04).
 * Each has its own worker pool in `config/horizon.php`, so a long `bulk`
 * backlog never holds up `notifications` or `assessments`.
 *
 * Every queued class names one with `#[Queue(QueueName::...)]`.
 */
enum QueueName: string
{
    /** Scoring and finalising attempts: the shortest waits (NFR-04). */
    case Assessments = 'assessments';

    /** Messages to people: SMS, mail and in-app notifications. */
    case Notifications = 'notifications';

    /** Everything else that is short: file checks, recalculations. */
    case Default = 'default';

    /** Long imports, exports and backfills, kept apart from everything else. */
    case Bulk = 'bulk';
}
