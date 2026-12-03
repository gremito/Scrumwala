<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * T8: this test used to assert 200 on `/`, but `/` has always redirected guests to the login page.
 * Assertion changed to the real behaviour with the owner's approval (2026-12-03).
 */
class ExampleTest extends TestCase {

	/**
	 * The home URL sends visitors to the login page.
	 *
	 * @return void
	 */
	public function testBasicExample()
	{
		$this->get('/')->assertRedirect('/auth/login');
	}

}
