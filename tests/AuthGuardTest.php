<?php

/**
 * Characterization tests for the authentication guard.
 * They pin current, intended behaviour so refactors / framework upgrades
 * cannot silently expose authenticated pages to guests.
 * No database access required.
 */
class AuthGuardTest extends TestCase {

	public function testRootRedirectsToLogin()
	{
		$response = $this->call('GET', '/');

		$this->assertEquals(302, $response->getStatusCode());
		$this->assertStringEndsWith('/auth/login', $response->headers->get('Location'));
	}

	public function testLoginPageIsReachableForGuests()
	{
		$response = $this->call('GET', '/auth/login');

		$this->assertEquals(200, $response->getStatusCode());
	}

	/**
	 * @dataProvider protectedGetRoutes
	 */
	public function testProtectedPagesRedirectGuestsToLogin($uri)
	{
		$response = $this->call('GET', $uri);

		$this->assertEquals(302, $response->getStatusCode(), "GET {$uri} must not be served to guests");
		$this->assertStringEndsWith('/auth/login', $response->headers->get('Location'));
	}

	/**
	 * Routes with an {id} are intentionally absent: route-model binding in
	 * RouteServiceProvider resolves them (404 on an empty DB) before the auth
	 * middleware runs. Cover them with DB-backed tests (docs/qa/testing-policy.md).
	 */
	public function protectedGetRoutes()
	{
		return [
			['/projects'],
			['/projects/create'],
			['/issues'],
			['/issues/create'],
			['/issues/search'],
			['/sprints'],
		];
	}

}
