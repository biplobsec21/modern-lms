<?php

namespace App\Providers;

use App\Actions\Auth\AuthenticateWithMobile;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\PasskeyLoginResponse;
use App\Http\Responses\TwoFactorLoginResponse;
use App\Rules\Mobile;
use App\Support\Tenancy\InvitationCodes;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(PasskeyLoginResponseContract::class, PasskeyLoginResponse::class);
        $this->app->singleton(TwoFactorLoginResponseContract::class, TwoFactorLoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        // Sign in with mobile number and password. The number is accepted in
        // local or international form; Fortify reports every failure with the
        // same generic message, whichever part was wrong.
        Fortify::authenticateUsing(function (Request $request) {
            $mobile = $request->input(Fortify::username());
            $password = $request->input('password');

            if (! is_string($mobile) || ! is_string($password)) {
                return null;
            }

            return app(AuthenticateWithMobile::class)->handle($mobile, $password);
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            // Reset is by one-time passcode (routes/password-reset.php), not Fortify's emailed link.
            'canResetPassword' => Route::has('password.request'),
            'status' => $request->session()->get('status'),
            'invitation' => $this->invitation($request),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            // Keyed by the normalized number, so local and international
            // spellings of one mobile share a single allowance.
            $username = $request->input(Fortify::username());
            $username = is_string($username) ? $username : '';

            $throttleKey = Str::transliterate(Mobile::normalize($username) ?? Str::lower($username)).'|'.$request->ip();

            return Limit::perMinute(5)->by($throttleKey)->response(function (Request $request, array $headers): never {
                // The route limiter answers before Fortify's own pipeline,
                // which would otherwise announce the lockout (AUD-01).
                event(new Lockout($request));

                throw new ThrottleRequestsException('Too Many Attempts.', null, $headers);
            });
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }

    /**
     * Get the pending organization invitation context for auth pages.
     *
     * @return array{code: string, organizationName: string}|null
     */
    private function invitation(Request $request): ?array
    {
        $invitationCode = $request->query('invitation');

        if (! is_string($invitationCode)) {
            return null;
        }

        $invitation = app(InvitationCodes::class)->findPending($invitationCode);

        if (! $invitation) {
            return null;
        }

        return [
            'code' => $invitation->code,
            'organizationName' => $invitation->organization->name,
        ];
    }
}
