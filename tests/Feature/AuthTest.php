<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * US1 (specs/001-platform-upgrade/spec.md): sign-in, registration, logout and password reset keep their
 * Laravel 5.1 behaviour (contracts/http-routes.md).
 */
class AuthTest extends TestCase {

	use RefreshDatabase;

	/**
	 * bcrypt hash written by the Laravel 5.1 / PHP 7.0 app for the test password 'rehearsal-pw-123'
	 * (captured from the pre-upgrade rehearsal database; not a real user).
	 */
	const LEGACY_HASH = '$2y$10$WQK5NQs/5j7mehJ4YOtNwuChlx3rIbL5OtBTtZeGySp6WTHLGr9sy';

	private function legacyUser()
	{
		$id = DB::table('users')->insertGetId([
			'name' => 'Legacy User',
			'email' => 'legacy@example.test',
			'password' => self::LEGACY_HASH,
			'created_at' => '2016-01-01 00:00:00',
			'updated_at' => '2016-01-01 00:00:00',
		]);

		return User::findOrFail($id);
	}

	public function testLoginPageRenders()
	{
		$this->get('/auth/login')->assertOk()->assertSee('E-Mail Address')->assertSee('Forgot Your Password?');
	}

	public function testUserCreatedBeforeTheUpgradeCanSignInWithTheSamePassword()
	{
		$user = $this->legacyUser();

		$this->post('/auth/login', ['email' => 'legacy@example.test', 'password' => 'rehearsal-pw-123'])
			->assertRedirect('/projects');

		$this->assertAuthenticatedAs($user);
	}

	public function testLoginRedirectsToTheIntendedPage()
	{
		$this->legacyUser();
		$this->get('/issues')->assertRedirect('/auth/login');

		$this->post('/auth/login', ['email' => 'legacy@example.test', 'password' => 'rehearsal-pw-123'])
			->assertRedirect('/issues');
	}

	public function testWrongPasswordKeepsTheEmailAndShowsTheError()
	{
		$this->legacyUser();

		$this->from('/auth/login')
			->post('/auth/login', ['email' => 'legacy@example.test', 'password' => 'wrong'])
			->assertRedirect('/auth/login')
			->assertSessionHasErrors(['email' => 'These credentials do not match our records.'])
			->assertSessionHasInput('email', 'legacy@example.test')
			->assertSessionMissing('_old_input.password');

		$this->assertGuest();
	}

	public function testLoginValidation()
	{
		$this->from('/auth/login')->post('/auth/login', ['email' => 'not-an-email', 'password' => ''])
			->assertRedirect('/auth/login')
			->assertSessionHasErrors(['email', 'password']);
	}

	public function testRegistrationCreatesAndSignsInTheUser()
	{
		$this->post('/auth/register', [
			'name' => 'New User',
			'email' => 'new@example.test',
			'password' => 'secret1',
			'password_confirmation' => 'secret1',
		])->assertRedirect('/projects');

		$this->assertAuthenticated();
		$this->assertDatabaseHas('users', ['email' => 'new@example.test', 'name' => 'New User']);
	}

	public function testRegistrationValidation()
	{
		$this->legacyUser();

		$this->from('/auth/register')->post('/auth/register', [
			'name' => '',
			'email' => 'legacy@example.test',
			'password' => '12345',
			'password_confirmation' => 'different',
		])->assertRedirect('/auth/register')->assertSessionHasErrors(['name', 'email', 'password']);

		$this->assertGuest();
		$this->assertSame(1, User::count());
	}

	public function testSignedInUserIsSentAwayFromGuestPages()
	{
		// Pre-existing target (no /home route) kept on purpose: ADR 0002 follow-ups.
		$this->actingAs($this->legacyUser())->get('/auth/login')->assertRedirect('/home');
	}

	public function testLogoutSignsOutAndRedirectsHome()
	{
		$this->actingAs($this->legacyUser())->get('/auth/logout')->assertRedirect('/');

		$this->assertGuest();
	}

	public function testPasswordResetFlowWithTheEmailedLink()
	{
		$this->legacyUser();

		$this->get('/password/email')->assertOk();
		$this->from('/password/email')->post('/password/email', ['email' => 'legacy@example.test'])
			->assertRedirect('/password/email')
			->assertSessionHas('status', 'We have e-mailed your password reset link!');

		// MAIL_MAILER=array (phpunit.xml): the 5.1 view emails.password with the 5.1 subject.
		$messages = app('mailer')->getSymfonyTransport()->messages();
		$this->assertCount(1, $messages);
		$email = $messages[0]->getOriginalMessage();
		$this->assertSame('Your Password Reset Link', $email->getSubject());
		$this->assertSame('legacy@example.test', $email->getTo()[0]->getAddress());
		$this->assertSame(1, preg_match('#/password/reset/([A-Za-z0-9]+)#', $email->getHtmlBody(), $m));
		$token = $m[1];

		$this->get('/password/reset/'.$token)->assertOk()->assertSee($token);

		// ResetsPasswords' default target: 5.1 also used redirectPath() = '/home' here.
		$this->post('/password/reset', [
			'token' => $token,
			'email' => 'legacy@example.test',
			'password' => 'new-pass',
			'password_confirmation' => 'new-pass',
		])->assertRedirect('/home');

		$this->assertAuthenticated();
		$this->assertTrue(\Illuminate\Support\Facades\Hash::check('new-pass', User::first()->password));
	}

	public function testPasswordResetForUnknownEmail()
	{
		$this->from('/password/email')->post('/password/email', ['email' => 'nobody@example.test'])
			->assertRedirect('/password/email')
			->assertSessionHasErrors(['email' => "We can't find a user with that e-mail address."]);
	}

}
