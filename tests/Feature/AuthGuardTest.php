<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Characterization tests for the authentication guard.
 * They pin current, intended behaviour so refactors / framework upgrades
 * cannot silently expose authenticated pages to guests.
 * No database access required (guests never reach a record lookup).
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

	#[DataProvider('protectedGetRoutes')]
	public function testProtectedPagesRedirectGuestsToLogin($uri)
	{
		$response = $this->call('GET', $uri);

		$this->assertEquals(302, $response->getStatusCode(), "GET {$uri} must not be served to guests");
		$this->assertStringEndsWith('/auth/login', $response->headers->get('Location'));
	}

	/**
	 * Routes with an {id} are covered in testIdRoutesRedirectGuestsBeforeLookingUpTheRecord.
	 */
	public static function protectedGetRoutes()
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

	public function testIdRoutesRedirectGuestsBeforeLookingUpTheRecord()
	{
		foreach (['/projects/1', '/projects/1/edit', '/projects/1/plan', '/issues/1', '/issues/1/edit'] as $uri) {
			$response = $this->get($uri);
			$this->assertSame(302, $response->getStatusCode(), "GET {$uri} must not be served to guests");
			$this->assertStringEndsWith('/auth/login', $response->headers->get('Location'));
		}
	}

	#[DataProvider('protectedWriteRoutes')]
	public function testWriteEndpointsRejectGuests($method, $uri)
	{
		$response = $this->call($method, $uri, ['_token' => 'x']);

		$this->assertSame(302, $response->getStatusCode(), "{$method} {$uri} must not be accepted from guests");
		$this->assertStringEndsWith('/auth/login', $response->headers->get('Location'));
	}

	public static function protectedWriteRoutes()
	{
		return [
			['POST', '/projects'],
			['PATCH', '/projects/1'],
			['POST', '/issues'],
			['PATCH', '/issues/1'],
			['POST', '/issues/quickAdd'],
			['POST', '/issues/statuschange'],
			['POST', '/issues/sprintchange'],
			['POST', '/issues/sortorder'],
			['POST', '/sprints/add'],
			['PATCH', '/sprints/activate'],
			['POST', '/sprints/complete'],
		];
	}

	/**
	 * The drag & drop endpoints are called with jQuery.ajax: guests get a plain 401, not a redirect (5.1 Authenticate).
	 */
	public function testAjaxGuestsGetUnauthorized()
	{
		$response = $this->post('/issues/sortorder', [], ['X-Requested-With' => 'XMLHttpRequest']);

		$response->assertStatus(401);
		$this->assertSame('Unauthorized.', $response->getContent());
	}

}
