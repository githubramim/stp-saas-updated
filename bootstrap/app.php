<?php

use App\Http\Middleware\AuditTenantBypass;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsurePlanFeature;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsurePlatformPermission;
use App\Http\Middleware\EnsureSubscriptionActive;
use App\Http\Middleware\EnsureTenantActive;
use App\Http\Middleware\EnforcePlanLimit;
use App\Http\Middleware\EnforceStorageLimit;
use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\MergeCleanParams;
use App\Http\Middleware\RememberPreviousUrl;
use App\Http\Middleware\ResolveTenantDomain;
use App\Http\Middleware\SetBranchScope;
use App\Http\Middleware\SetInstituteScope;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Terminate TLS at the load balancer; trust its forwarded headers so
        // $request->secure() and generated URLs stay correct in production.
        $middleware->trustProxies(at: '*');

        // HTTPS is mandatory for tenant credentials/session cookies.
        $middleware->web(prepend: [ForceHttps::class]);

        // Branch data isolation (BRD module #21): binds the selected branch
        // for authenticated institute users so the "branch" global scope on
        // Student/Transaction filters every query to that branch only.
        // Appended to the web group so it runs after StartSession/auth.
        $middleware->web(append: [
            SetLocale::class,
            ResolveTenantDomain::class,
            SetInstituteScope::class,
            SetBranchScope::class,
            EnsureTenantActive::class,
            EnsureSubscriptionActive::class,
            EnforceStorageLimit::class,
            MergeCleanParams::class,
            RememberPreviousUrl::class,
            AuditTenantBypass::class,
        ]);

        // Payment gateways POST to these URLs without a Laravel CSRF token.
        // The callbacks are verified server-to-server instead.
        $middleware->validateCsrfTokens(except: [
            'webhooks/*',
            'billing/payment/*',
        ]);

        // Role/ability checks for routes: ->middleware('permission:accounts.manage')
        $middleware->alias([
            'permission' => EnsurePermission::class,
            'subscription.active' => EnsureSubscriptionActive::class,
            'plan.limit' => EnforcePlanLimit::class,
            'plan.feature' => EnsurePlanFeature::class,
            'plan.storage' => EnforceStorageLimit::class,
            'platform' => EnsurePlatformAdmin::class,
            'platform.permission' => EnsurePlatformPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
