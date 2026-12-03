<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
	->withRouting(
		web: __DIR__.'/../routes/web.php',
		commands: __DIR__.'/../routes/console.php',
	)
	->withMiddleware(function (Middleware $middleware): void {
		// Same targets as the Laravel 5.1 Authenticate / RedirectIfAuthenticated middleware.
		// '/home' has no route (pre-existing, see ADR 0002 follow-ups); kept to preserve behaviour.
		$middleware->redirectGuestsTo('auth/login');
		$middleware->redirectUsersTo('/home');

		// Laravel 5.4+ global middleware that 5.1 did not have. They turn '' into null / trim input, which breaks
		// NOT NULL columns with '' defaults (issues.description) and "optional" date fields validated with
		// `sometimes|date_format`. Removed to keep the 5.1 input semantics (ADR 0002).
		$middleware->remove([
			\Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
			\Illuminate\Foundation\Http\Middleware\TrimStrings::class,
		]);
	})
	->withExceptions(function (Exceptions $exceptions): void {
		// 5.1 answered unauthenticated ajax calls with a plain-text 401 instead of a redirect.
		$exceptions->render(function (AuthenticationException $e, Request $request) {
			if ($request->ajax()) {
				return response('Unauthorized.', 401);
			}
		});
	})->create();
