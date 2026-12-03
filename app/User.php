<?php namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Mail;

class User extends Authenticatable {

	use HasFactory;

	/**
	 * The database table used by the model.
	 *
	 * @var string
	 */
	protected $table = 'users';

	/**
	 * The attributes that are mass assignable.
	 *
	 * @var array
	 */
	protected $fillable = ['name', 'email', 'password'];

	/**
	 * The attributes excluded from the model's JSON form.
	 *
	 * @var array
	 */
	protected $hidden = ['password', 'remember_token'];

	/*
	 * A user can have many projects
	 */
	public function projects()
	{
		return $this->hasMany('App\Project');
	}

	/*
	 * A user can have many issues
	 */
	public function issues()
	{
		return $this->hasMany('App\Issue');
	}

	/**
	 * Keep the Laravel 5.1 reset e-mail (view emails.password, same subject) instead of the framework notification.
	 *
	 * @param  string  $token
	 */
	public function sendPasswordResetNotification($token)
	{
		$email = $this->getEmailForPasswordReset();
		Mail::send('emails.password', ['token' => $token], function ($message) use ($email) {
			$message->to($email)->subject('Your Password Reset Link');
		});
	}

	/**
	 * Factory lives in database/factories/UserFactory.php (models are not under App\Models).
	 */
	protected static function newFactory()
	{
		return \Database\Factories\UserFactory::new();
	}

}
