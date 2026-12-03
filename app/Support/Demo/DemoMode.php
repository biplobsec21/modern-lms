<?php

declare(strict_types=1);

namespace App\Support\Demo;

use App\Domain\Identity\MobileNumber;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;

/**
 * Reads the demo-mode settings. Demo mode never counts as on in production,
 * whatever the configuration says.
 */
final readonly class DemoMode
{
    public function __construct(private Repository $config, private Application $app) {}

    public function enabled(): bool
    {
        return $this->config->get('demo.enabled') === true && ! $this->app->environment('production');
    }

    /**
     * The fixed passcode accepted in place of an issued one, or null when demo mode is off.
     */
    public function otp(): ?string
    {
        $otp = $this->config->get('demo.otp');

        if (! $this->enabled() || (! is_string($otp) && ! is_int($otp)) || (string) $otp === '') {
            return null;
        }

        return (string) $otp;
    }

    /**
     * Whether the number belongs to the reserved demo block or to a demo persona.
     * Such numbers are never messaged. This does not depend on demo mode being on,
     * but it never applies in production: the reserved block is a real operator
     * range there, and those subscribers must receive their passcodes.
     */
    public function isDemoMobile(string $e164): bool
    {
        if ($this->app->environment('production')) {
            return false;
        }

        $prefix = $this->config->get('demo.reserved_prefix');

        if (is_string($prefix) && $prefix !== '' && str_starts_with($e164, $prefix)) {
            return true;
        }

        return in_array($e164, $this->personaMobiles(), true);
    }

    /**
     * @return list<string> Persona mobile numbers in E.164.
     */
    private function personaMobiles(): array
    {
        $personas = $this->config->get('demo.personas');
        $region = $this->config->get('lms.phone_region');
        $mobiles = [];

        foreach (is_array($personas) ? $personas : [] as $persona) {
            $mobile = is_array($persona) ? ($persona['mobile'] ?? null) : $persona;

            if (! is_string($mobile)) {
                continue;
            }

            $mobiles[] = MobileNumber::tryParse($mobile, is_string($region) ? $region : 'BD')?->e164() ?? $mobile;
        }

        return $mobiles;
    }
}
