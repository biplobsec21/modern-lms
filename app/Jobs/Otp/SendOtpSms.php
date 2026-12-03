<?php

declare(strict_types=1);

namespace App\Jobs\Otp;

use App\Models\OtpChallenge;
use App\Support\Queue\QueueName;
use App\Support\Sms\SmsDeliveryFailed;
use App\Support\Sms\SmsSender;
use App\Support\Tenancy\Jobs\RunsWithoutOrganization;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

/**
 * Hands a passcode message to the SMS driver.
 *
 * The message contains the passcode, so the payload is encrypted on the queue
 * and a failure is reported by challenge ID only.
 */
#[Queue(QueueName::Notifications)]
#[Tries(3)]
#[Timeout(30)]
final class SendOtpSms implements RunsWithoutOrganization, ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $challengeId,
        private readonly string $mobile,
        #[\SensitiveParameter] private readonly string $message,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [5, 20];
    }

    /**
     * @throws SmsDeliveryFailed
     */
    public function handle(SmsSender $sender): void
    {
        $challenge = OtpChallenge::query()->find($this->challengeId);

        // A retry must not deliver a passcode that can no longer be used.
        if ($challenge === null
            || $challenge->consumed_at !== null
            || $challenge->invalidated_at !== null
            || $challenge->expires_at->isPast()) {
            return;
        }

        try {
            $sender->send($this->mobile, $this->message);
        } catch (Throwable $exception) {
            throw SmsDeliveryFailed::forChallenge($this->challengeId, $exception);
        }
    }
}
