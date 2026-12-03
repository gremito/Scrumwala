<?php namespace App\Providers;

use App\Support\Html\FormBuilder;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider {

	/**
	 * Register any application services.
	 *
	 * @return void
	 */
	public function register()
	{
		$this->app->singleton('form', function ($app) {
			return new FormBuilder($app['url'], null, $app['session.store']);
		});
	}

	/**
	 * Bootstrap any application services.
	 *
	 * @return void
	 */
	public function boot()
	{
		// The views use Bootstrap (5.1 shipped Bootstrap-markup pagination; Laravel 13 defaults to Tailwind).
		Paginator::useBootstrapFive();
	}

}
