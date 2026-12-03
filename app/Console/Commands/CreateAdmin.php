<?php

namespace App\Console\Commands;

use App\Actions\Users\CreateOrganizationOwner;
use App\Domain\DomainException;
use App\Domain\Identity\MobileNumber;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

#[Signature('lms:create-admin
    {name : Full name of the administrator}
    {mobile : Mobile number, local or international form}
    {--organization= : Name of the organization (default: "<name>\'s Organization")}
    {--password= : Temporary password (default: a random one, printed once)}')]
#[Description('Create the first administrator (owner) of a new organization')]
class CreateAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(CreateOrganizationOwner $createOrganizationOwner): int
    {
        $name = Str::squish((string) $this->argument('name'));
        $mobileInput = (string) $this->argument('mobile');
        $organizationOption = $this->option('organization');
        $passwordOption = $this->option('password');

        if ($name === '' || mb_strlen($name) > 255) {
            $this->components->error('Enter a name of 1 to 255 characters.');

            return self::FAILURE;
        }

        $mobile = MobileNumber::tryParse($mobileInput, config()->string('lms.phone_region'));

        if ($mobile === null) {
            $this->components->error("\"{$mobileInput}\" is not a valid mobile number.");

            return self::FAILURE;
        }

        $generated = ! is_string($passwordOption) || $passwordOption === '';
        $password = $generated ? Str::password(20) : $passwordOption;

        if (! $generated) {
            $validator = Validator::make(['password' => $password], ['password' => ['string', Password::defaults()]]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $this->components->error($message);
                }

                return self::FAILURE;
            }
        }

        $organizationName = is_string($organizationOption) && trim($organizationOption) !== '' ? $organizationOption : "{$name}'s Organization";

        try {
            $user = $createOrganizationOwner->handle($name, $mobile, $organizationName, $password);
        } catch (DomainException $exception) {
            $this->components->error(__($exception->getMessage(), $exception->replacements()));

            return self::FAILURE;
        }

        $this->components->info("Owner account created for {$user->name} ({$user->mobile}) in \"{$user->currentOrganization?->name}\".");

        if ($generated) {
            $this->line("  Temporary password: {$password}");
            $this->components->warn('This password is shown only once. It must be changed at first sign-in.');
        } else {
            $this->line('  The password you supplied must be changed at first sign-in.');
        }

        return self::SUCCESS;
    }
}
