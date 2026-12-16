<?php

use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\RequestPerformance;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->append(RequestPerformance::class);
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            SetLocale::class,
            EnsurePasswordIsChanged::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            if (! $request->routeIs('profile.sms.send-code')) {
                return null;
            }

            $message = __('Too many verification codes were requested. Wait 15 minutes before requesting another.');

            if ($request->expectsJson()) {
                session()->flash('sms_verification_pending', true);

                return response()->json([
                    'success' => false,
                    'pending' => true,
                    'message' => $message,
                    'errors' => ['phone_number' => [$message]],
                ], 429);
            }

            return redirect()->route('profile.edit')
                ->withErrors(['phone_number' => $message])
                ->withInput($request->only('phone_number'))
                ->with('sms_verification_pending', true);
        });
    })->create();
