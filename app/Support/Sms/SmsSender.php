<?php

declare(strict_types=1);

namespace App\Support\Sms;

/**
 * Delivers a text message to a mobile number.
 */
interface SmsSender
{
    /**
     * @param  string  $mobileE164  Recipient in E.164 form, e.g. +8801712345678.
     */
    public function send(string $mobileE164, string $message): void;
}
