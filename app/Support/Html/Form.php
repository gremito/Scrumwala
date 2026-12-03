<?php namespace App\Support\Html;

use Illuminate\Support\Facades\Facade;

/**
 * `Form::` in Blade views (alias registered in config/app.php).
 *
 * @see FormBuilder
 */
class Form extends Facade {

	protected static function getFacadeAccessor()
	{
		return 'form';
	}

}
