<?php namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;

/**
 * Password reset (Laravel 5.1 ResetsPasswords, now via laravel/ui traits). Views keep their 5.1 names.
 */
class PasswordController extends Controller {

	// Both traits define broker()/credentials(). The reset variant is a superset: the broker ignores the token and
	// every *password* key when it looks the user up for a reset link, so it serves both actions.
	use SendsPasswordResetEmails, ResetsPasswords {
		ResetsPasswords::broker insteadof SendsPasswordResetEmails;
		ResetsPasswords::credentials insteadof SendsPasswordResetEmails;
	}

	public function showLinkRequestForm()
	{
		return view('auth.password');
	}

	public function showResetForm(Request $request, $token = null)
	{
		return view('auth.reset')->with(['token' => $token, 'email' => $request->email]);
	}

	/**
	 * 5.1 rules (min:6) instead of the laravel/ui default (Password::defaults(), min:8).
	 */
	protected function rules()
	{
		return [
			'token' => 'required',
			'email' => 'required|email',
			'password' => 'required|confirmed|min:6',
		];
	}

}
