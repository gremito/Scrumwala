<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Pre-existing failure (tech debt T8): `/` redirects to the login page, so this assertion fails.
 * Kept unchanged on purpose — the owner decides whether to fix or replace it (AGENTS.md §10).
 */
class ExampleTest extends TestCase {

	/**
	 * A basic functional test example.
	 *
	 * @return void
	 */
	public function testBasicExample()
	{
		$response = $this->call('GET', '/');

		$this->assertEquals(200, $response->getStatusCode());
	}

}
