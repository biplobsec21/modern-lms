<?php

use App\Domain\DomainException;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnsureFeatureEnabled;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveOrganization;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SetOrganizationUrlDefaults;
use App\Http\Responses\DomainExceptionResponse;
use App\Support\Tenancy\UserOrganizations;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignRequestId::class);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            // Before Inertia shares the locale and its translations.
            SetLocale::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SetOrganizationUrlDefaults::class,
            // Every web route, present and future, is closed to a user who still
            // has a temporary password, except set-password and logout.
            EnsurePasswordChanged::class,
        ]);

        // Select the organization before route-model binding, so child models
        // in the address resolve only inside it (TEN-05).
        $middleware->prependToPriorityList(SubstituteBindings::class, ResolveOrganization::class);

        // A signed-in visitor on a guest page (login, forgot password) goes to
        // the organization they would land in after signing in.
        $middleware->redirectUsersTo(function (Request $request): string {
            $organization = $request->user()
                ? app(UserOrganizations::class)->landingFor($request->user())
                : null;

            if ($organization !== null) {
                return route('dashboard', ['organization' => $organization->slug]);
            }

            return $request->user()?->isPlatformStaff() ? route('platform.home') : route('no-organization');
        });

        $middleware->alias([
            'password.changed' => EnsurePasswordChanged::class,
            // Routes of an optional module: 404 while it is off (ORG-11).
            'feature' => EnsureFeatureEnabled::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->dontReport(DomainException::class);

        $exceptions->render(
            fn (DomainException $exception, Request $request) => (new DomainExceptionResponse)($exception, $request),
        );

        // A request larger than the server accepts never reaches a
        // controller, and its session is not started, so nothing can be
        // flashed. A page that sent it in the background, or as an Inertia
        // form, gets a message it can show in place of an error page
        // (RES-09).
        $exceptions->render(
            fn (PostTooLargeException $exception, Request $request) => $request->expectsJson() || $request->hasHeader('X-Inertia')
                ? response()->json(['message' => __('The file is larger than this server accepts.')], 413)
                : null,
        );
    })->create();
